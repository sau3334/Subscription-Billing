<!doctype html>
<html lang="en">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Meter · Merchant dashboard</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f4f6fa;color:#17263d;font:15px system-ui,sans-serif;font-variant-numeric:tabular-nums}
header{background:#11233e;color:white}main,nav{width:min(1120px,92%);margin:auto}nav,hgroup,form,.pair{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
nav{padding:20px 0}nav strong{font-size:23px;letter-spacing:-1px}nav strong:before{content:"▥";color:#69ebcc;margin-right:9px}
input,button{font:inherit;border:1px solid #dae2ef;padding:9px;border-radius:7px;width:120px}input[type=number]{width:65px}button{background:#80efd3;font-weight:650;color:#122837;cursor:pointer;border:none;width:auto;padding:10px 15px}button:hover{background:#47d5b3}
hgroup{margin:28px 0 18px}h1{margin:0;font-size:28px}h2{font-size:17px;margin:0 0 12px}small,summary{font-size:13px;color:#52647e}
.grid{display:grid;gap:18px;margin-bottom:18px;grid-template-columns:repeat(3,1fr)}article{background:white;border:1px solid #dfe5ee;border-radius:14px;padding:22px;min-width:0;overflow:auto}
.wide{grid-column:span 2}b{display:block;font-size:26px;margin:6px 0;letter-spacing:-.6px}.accent{background:#124d49;color:white}.accent small{color:#c7f0e4}
table{border-collapse:collapse;width:100%;text-align:right;font-size:14px}td,th{padding:12px 4px;border-bottom:1px solid #edf0f6}th{font-weight:500;color:#52647e}td:first-child,th:first-child{text-align:left}
#risk span{color:#b43626;background:#fff0eb;padding:5px 9px;border-radius:6px}.pair{margin:12px 0}
svg{display:block;width:100%;height:135px;margin:15px 0 5px;background:repeating-linear-gradient(#e8eef6 0 1px,transparent 1px 33px)}
summary{cursor:pointer;padding:12px 0}#msg{color:#a13921}main{padding-bottom:44px}p{line-height:1.55}
@media(max-width:750px){.grid{grid-template-columns:1fr}.wide{grid-column:auto}article{padding:16px}form{gap:7px}nav{gap:14px}td,th{font-size:13px}}
</style>
<header><nav><strong>Meter</strong><form id="auth">
<input type="number" min="1" required value="1" aria-label="Merchant ID" id="merchant">
<input type="password" required placeholder="API key" autocomplete="off" aria-label="API key" id="key">
<button>Load dashboard</button></form></nav></header>
<main>
<p id="msg" role="status">Enter your merchant ID and API key above.</p>
<div hidden id="panel">
<hgroup><h1 id="name"></h1><small id="cycle"></small></hgroup>
<div class="grid">
<article><small>Current cycle usage</small><b id="units"></b><small id="allow"></small></article>
<article class="accent"><small>Projected overage revenue</small><b id="revenue"></b><small>At the current daily pace</small></article>
<article><small>Active subscriptions</small><b id="count"></b><small id="plans"></small></article>
<article class="wide"><h2>Top 5 customers</h2><table><thead><tr><th>Customer</th><th>Units</th><th>Allowance used</th></tr></thead><tbody id="top"></tbody></table></article>
<article><h2>Churn risk</h2><small id="compare"></small><div id="risk"></div></article>
<article class="wide"><h2>Daily usage · 30 days</h2><small id="peak"></small>
<svg viewBox="0 0 580 140" preserveAspectRatio="none" role="img" aria-label="Daily usage in units"><polyline id="plot" fill="none" stroke="#087c78" stroke-width="3"/></svg>
<small id="range"></small><details><summary>View daily totals</summary><table><tbody id="days"></tbody></table></details></article>
<article><h2>Metering schedule</h2><p>Usage totals refresh hourly at 30 minutes past the hour, UTC.</p><p>Invoices run at 00:10 UTC after month end.</p><small>120 usage requests per minute per key · 10 minute pricing cache</small></article>
<article style="grid-column:1/-1"><h2>Recent invoices</h2><small>Expand an invoice to see the charges for each plan period. End dates are exclusive.</small><div id="bills"></div></article>
</div></div></main>
<script>
const el=id=>document.getElementById(id), fmt=n=>n.toLocaleString('en-IN'),
money=p=>(p/100).toLocaleString('en-IN',{style:'currency',currency:'INR'});
function add(parent,tag,value=''){
 const node=document.createElement(tag);node.textContent=value;parent.append(node);return node;
}
function row(parent,values){const tr=add(el(parent),'tr');values.forEach(v=>add(tr,'td',v))}
el('auth').onsubmit=async e=>{
 e.preventDefault();el('panel').hidden=true;el('msg').textContent='Loading…';
 const get=async path=>{
 const response=await fetch('/merchants/'+el('merchant').value+'/'+path,{headers:{Authorization:'Bearer '+el('key').value,Accept:'application/json'}});
 if(!response.ok)throw Error('Unable to load data. Check the merchant ID and API key.');return response.json()};
 try{
 const [d,bills]=await Promise.all([get('dashboard'),get('invoices')]);
 for(const id of ['risk','top','days','bills'])el(id).replaceChildren();
 const dates=Object.keys(d.trend),peak=Math.max(...Object.values(d.trend));
 const fields={name:d.merchant,cycle:'Monthly cycle from '+d.cycle_start+' · UTC',units:fmt(d.units)+' units',allow:fmt(d.allowance)+' included units',revenue:money(d.projected_overage_paise),count:Object.values(d.active_plans).reduce((a,b)=>a+b,0),plans:Object.entries(d.active_plans).map(([p,n])=>p+' × '+n).join('  ·  '),compare:'Over 50% down vs. last month through '+d.comparison_through,peak:'Peak of '+fmt(peak)+' units',range:dates[0]+' — '+dates.at(-1)};
 for(const [id,value] of Object.entries(fields))el(id).textContent=value;
 d.top_five.forEach(c=>row('top',[c.name,fmt(c.units),c.allowance?(100*c.units/c.allowance).toFixed(1)+'%':'—']));
 for(const c of d.churn_risk){const pair=add(el('risk'),'div',c.name);pair.className='pair';add(pair,'span','↓ '+c.drop_percent+'%')}
 if(!d.churn_risk.length)add(el('risk'),'p','No customers flagged.');
 el('plot').setAttribute('points',dates.map((day,i)=>[20*i,136-131*d.trend[day]/(peak||1)].join(',')).join(' '));
 dates.forEach(day=>row('days',[day,fmt(d.trend[day])]));
 for(const bill of bills.data){
 const detail=add(el('bills'),'details');
 add(detail,'summary',bill.cycle_start.slice(0,7)+' · '+bill.name+' · '+money(bill.total_paise));
 for(const l of bill.breakdown.lines)add(detail,'p',l.plan.name+' · '+l.start+' to '+l.until+' · '+l.days+' days · '+fmt(l.units)+' / '+fmt(l.allowance)+' units · Base '+money(l.fee)+' + overage '+money(l.overage));
 }
 if(!bills.data.length)add(el('bills'),'p','No invoices yet.');
 el('msg').textContent='';el('panel').hidden=false;
 }catch(err){el('msg').textContent=err.message}
};
</script></html>
