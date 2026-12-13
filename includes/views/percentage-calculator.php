<p class="muted">Solve “what is X% of Y”, “X is what percent of Y”, and percent increase or decrease.</p>
<div class="controls">
    <div class="field">
        <label for="pctA">X (percent or amount)</label>
        <input id="pctA" type="number" step="any" placeholder="15">
    </div>
    <div class="field">
        <label for="pctB">Y (number)</label>
        <input id="pctB" type="number" step="any" placeholder="200">
    </div>
</div>
<div class="controls">
    <button class="btn btn-primary" type="button" data-pct="of">What is X% of Y?</button>
    <button class="btn" type="button" data-pct="is">X is what % of Y?</button>
    <button class="btn" type="button" data-pct="change">% change from X to Y</button>
</div>
<div class="result is-on">
    <div class="stat"><b id="pctOut">—</b><span id="pctExplain">Enter numbers, then pick a calculation.</span></div>
</div>
