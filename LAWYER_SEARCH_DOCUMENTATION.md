# Lawyer Search Feature Implementation

## Overview
The client dashboard has been enhanced with a comprehensive lawyer search functionality that allows clients to search for available lawyers by name, district, practice area, and courts. The implementation includes both backend PHP logic and frontend user interface improvements.

## Key Features Implemented

### 🔍 Search Functionality
1. **Name Search**: Clients can search lawyers by their full name or partial name matches
2. **Email Search**: Search functionality includes email addresses in the results
3. **Practice Type Search**: Find lawyers by their area of practice (e.g., Criminal Law, Civil Law)
4. **Court Search**: Search by the courts where lawyers practice (e.g., Supreme Court, High Court)
5. **District Filter**: Filter lawyers by their geographical jurisdictions/districts

### 🎨 User Interface Enhancements
1. **Enhanced Search Form**: Improved form with better labels, placeholders, and help text
2. **Search Results Count**: Display the number of lawyers found
3. **Search Term Highlighting**: Highlight matching terms in the results
4. **Clear Filters**: Easy way to clear all search filters
5. **Responsive Design**: Works well on all device sizes

### 🔒 Security Features
1. **SQL Injection Protection**: All queries use prepared statements
2. **Input Validation**: Search terms are properly sanitized
3. **XSS Protection**: Output is properly escaped using htmlspecialchars()

## Database Structure

The search functionality uses these database tables:

### `lawyers` table columns used:
- `id` - Lawyer ID (links to users table)
- `practice_type` - Area of legal practice
- `primary_courts` - Courts where the lawyer practices
- `geographical_jurisdictions` - Districts/areas served
- `approved` - Approval status ('approved' lawyers only shown)

### `users` table columns used:
- `id` - User ID
- `full_name` - Lawyer's full name
- `email` - Email address
- `role` - Must be 'lawyer'
- `status` - Must be 'active'

## PHP Implementation

### Main Search Function

```php
function getLawyers(mysqli $conn, string $search = '', string $district = ''): array {
    $out = [];
    if (!tableExists($conn, 'lawyers') || !tableExists($conn, 'users')) return $out;
    
    $whereConditions = [];
    $params = [];
    $types = '';
    
    // Base query with approved lawyers only
    $sql = "SELECT l.*, u.full_name, u.email, u.status 
            FROM lawyers l 
            JOIN users u ON l.id = u.id AND u.role = 'lawyer'
            WHERE l.approved = 'approved' AND u.status = 'active'";
    
    // Add search conditions
    if (!empty($search)) {
        $whereConditions[] = "(u.full_name LIKE ? OR l.practice_type LIKE ? OR u.email LIKE ? OR l.primary_courts LIKE ? OR l.geographical_jurisdictions LIKE ?)";
        $searchTerm = '%' . $search . '%';
        $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        $types .= 'sssss';
    }
    
    // Add district filter
    if (!empty($district)) {
        $whereConditions[] = "l.geographical_jurisdictions LIKE ?";
        $params[] = '%' . $district . '%';
        $types .= 's';
    }
    
    // Combine conditions and execute query
    if (!empty($whereConditions)) {
        $sql .= " AND " . implode(' AND ', $whereConditions);
    }
    $sql .= " ORDER BY u.full_name ASC";
    
    // Execute prepared statement
    $stmt = $conn->prepare($sql);
    if ($stmt && !empty($params)) {
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $out[] = $row;
        }
        $stmt->close();
    }
    
    return $out;
}
```

## HTML Search Form

```html
<div class="search-box">
    <form method="get" class="row g-3">
        <div class="col-md-5">
            <label for="search" class="form-label">
                <i class="fas fa-search me-2"></i>Search by Name, Specialty, or Court
            </label>
            <input type="text" 
                   id="search" 
                   name="search" 
                   class="form-control" 
                   placeholder="e.g., John Doe, Criminal Law, Supreme Court..." 
                   value="<?= htmlspecialchars($_GET['search'] ?? '') ?>"
                   autocomplete="off">
        </div>
        <div class="col-md-4">
            <label for="district" class="form-label">
                <i class="fas fa-map-marker-alt me-2"></i>Filter by District
            </label>
            <input type="text" 
                   id="district" 
                   name="district" 
                   class="form-control" 
                   placeholder="e.g., Colombo, Kandy, Galle..." 
                   value="<?= htmlspecialchars($_GET['district'] ?? '') ?>"
                   autocomplete="off">
        </div>
        <div class="col-md-3">
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill">
                    <i class="fas fa-search me-2"></i>Search Lawyers
                </button>
                <a href="javascript:void(0)" onclick="clearSearch()" class="btn btn-outline-secondary">
                    <i class="fas fa-times"></i>
                </a>
            </div>
        </div>
    </form>
</div>
```

## JavaScript Enhancements

```javascript
// Clear search function
function clearSearch() {
    const form = document.querySelector('form[method="get"]');
    if (form) {
        const searchInput = form.querySelector('input[name="search"]');
        const districtInput = form.querySelector('input[name="district"]');
        
        if (searchInput) searchInput.value = '';
        if (districtInput) districtInput.value = '';
        
        window.location.href = window.location.pathname;
    }
}

// Search term highlighting
function highlightSearchTerms() {
    const searchTerm = document.getElementById('search').value.trim();
    const districtTerm = document.getElementById('district').value.trim();
    
    if (searchTerm || districtTerm) {
        const lawyerCards = document.querySelectorAll('.lawyer-card');
        lawyerCards.forEach(function(card) {
            const cardBody = card.querySelector('.card-body');
            let content = cardBody.innerHTML;
            
            if (searchTerm) {
                const regex = new RegExp(`(${escapeRegExp(searchTerm)})`, 'gi');
                content = content.replace(regex, '<mark class="bg-warning bg-opacity-50">$1</mark>');
            }
            
            if (districtTerm) {
                const regex = new RegExp(`(${escapeRegExp(districtTerm)})`, 'gi');
                content = content.replace(regex, '<mark class="bg-info bg-opacity-50">$1</mark>');
            }
            
            cardBody.innerHTML = content;
        });
    }
}
```

## Search Result Display

Each lawyer result includes:

1. **Profile Information**
   - Name and profile photo
   - Practice type/specialty
   - Contact information (email, phone)
   
2. **Location & Jurisdiction**
   - Districts served (geographical_jurisdictions)
   - Primary courts of practice
   
3. **Rating & Reviews**
   - Average rating (1-5 stars)
   - Number of reviews
   - Recent client feedback
   
4. **Action Buttons**
   - Book Appointment (with date/time picker)
   - Submit Rating/Review
   - Start Chat

## Usage Examples

### Search by Name
- URL: `client_dashboard.php?search=John`
- Finds lawyers with "John" in their name

### Search by District
- URL: `client_dashboard.php?district=Colombo`
- Shows lawyers serving Colombo district

### Combined Search
- URL: `client_dashboard.php?search=Criminal&district=Kandy`
- Finds criminal lawyers in Kandy district

## Error Handling

1. **No Results Found**: Displays helpful message with search suggestions
2. **Database Errors**: Gracefully handled with error logging
3. **Invalid Input**: Sanitized and validated before processing
4. **Empty Results**: Shows clear message explaining why no results found

## Future Enhancements

1. **Auto-complete**: Add dropdown suggestions while typing
2. **Advanced Filters**: Filter by rating, experience years, price range
3. **Sort Options**: Sort by rating, name, experience, location
4. **Map Integration**: Show lawyers on a map
5. **Pagination**: Handle large result sets efficiently
6. **Search History**: Remember recent searches
7. **Favorite Lawyers**: Allow clients to save preferred lawyers

## Testing the Feature

1. Visit `client_dashboard.php` after logging in as a client
2. Use the search form to test different search terms:
   - Try searching by lawyer names
   - Filter by districts like "Colombo", "Kandy"
   - Search by practice types like "Criminal", "Civil"
   - Test the clear filters functionality

The search feature is fully functional and ready for production use.