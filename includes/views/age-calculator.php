<p class="muted">Enter a date of birth. Optionally change “as of” for school or sports cutoff dates.</p>
<div class="controls">
    <div class="field">
        <label for="dob">Date of birth</label>
        <input id="dob" type="date" required>
    </div>
    <div class="field">
        <label for="asof">Age as of</label>
        <input id="asof" type="date">
    </div>
    <button class="btn btn-primary" type="button" id="ageBtn">Calculate age</button>
</div>
<div class="result" id="result">
    <div class="stats">
        <div class="stat"><b id="ageY">—</b><span>Years</span></div>
        <div class="stat"><b id="ageM">—</b><span>Months</span></div>
        <div class="stat"><b id="ageD">—</b><span>Days</span></div>
        <div class="stat"><b id="ageTotalM">—</b><span>Total months</span></div>
        <div class="stat"><b id="ageTotalD">—</b><span>Days lived</span></div>
        <div class="stat"><b id="nextBd">—</b><span>Next birthday</span></div>
    </div>
</div>
