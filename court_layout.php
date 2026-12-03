<?php
// This file contains the new layout for the Primary Court of Practice section
// Copy this code to replace the corresponding section in register.php

// Courts arranged in 3 rows
$courtsRow1 = ["Supreme Court", "Court of Appeal", "High Court"];
$courtsRow2 = ["District Court", "Magistrate's Court", "Labour Tribunal"];
$courtsRow3 = ["Industrial Court", "Commercial High Court"];

// First row
echo '<div class="row mb-2">';
foreach ($courtsRow1 as $c) {
  echo '<div class="col-md-4">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="primary_courts[]" value="'.htmlspecialchars($c).'" id="court'.str_replace([' ', '\''], '', $c).'"> 
            <label class="form-check-label" for="court'.str_replace([' ', '\''], '', $c).'">'.htmlspecialchars($c).'</label>
          </div>
        </div>';
}
echo '</div>';

// Second row
echo '<div class="row mb-2">';
foreach ($courtsRow2 as $c) {
  echo '<div class="col-md-4">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="primary_courts[]" value="'.htmlspecialchars($c).'" id="court'.str_replace([' ', '\''], '', $c).'"> 
            <label class="form-check-label" for="court'.str_replace([' ', '\''], '', $c).'">'.htmlspecialchars($c).'</label>
          </div>
        </div>';
}
echo '</div>';

// Third row - Industrial Court, Commercial High Court, and Other
echo '<div class="row">';
foreach ($courtsRow3 as $c) {
  echo '<div class="col-md-4">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="primary_courts[]" value="'.htmlspecialchars($c).'" id="court'.str_replace([' ', '\''], '', $c).'"> 
            <label class="form-check-label" for="court'.str_replace([' ', '\''], '', $c).'">'.htmlspecialchars($c).'</label>
          </div>
        </div>';
}
// Add the "Other" option in the third row
echo '<div class="col-md-4">
        <div class="form-check">
          <input class="form-check-input" type="checkbox" name="primary_courts[]" value="Other" id="courtOther"> 
          <label class="form-check-label" for="courtOther">Other</label>
        </div>
      </div>';
echo '</div>';
?>
<div class="row mt-2">
  <div class="col-md-12">
    <input type="text" name="other_court" class="form-control" placeholder="If Other, please specify">
  </div>
</div>