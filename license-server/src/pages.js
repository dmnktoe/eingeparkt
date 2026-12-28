const STYLE = `
@font-face { font-family: Anton; src: url("/anton.woff2") format("woff2"); font-display: swap; }
:root { --bg: #fff; --text: #000; --muted: #595959; --line: #d4d4d4; --sign: #0f5fd0; --gutter: clamp(1rem, 2.2vw, 2rem); --display: Anton, "Arial Narrow", Impact, sans-serif; --paint: 1px solid rgb(255 255 255 / .35); color-scheme: light dark; }
@media (prefers-color-scheme: dark) { :root { --bg: #000; --text: #fff; --muted: #a3a3a3; --line: #404040; --sign: #6fb1ff; } }
*, *::before, *::after { box-sizing: border-box; }
body { margin: 0; background: var(--bg); color: var(--text); font: 1rem/1.5 Arial, Helvetica, sans-serif; }
h1, h2, p, ol, ul, dl, dd { margin: 0; }
h1, h2 { font-family: var(--display); font-weight: 400; line-height: 1.1; text-wrap: balance; }
a { color: var(--sign); text-underline-offset: .18em; }
:focus-visible { outline: 2px solid currentColor; outline-offset: 3px; }
.wrap { max-width: 72rem; margin: 0 auto; padding: 0 var(--gutter); }
.lot { background: #000; color: #fff; }
.lot a { color: #fff; }
.brand { display: inline-flex; align-items: center; gap: .6rem; padding: .9rem 0; font: 1.5rem/1 var(--display); text-decoration: none; }
.sign { display: grid; place-items: center; width: 2.25rem; height: 2.25rem; border-radius: .45rem; background: #0f5fd0; font: 1.5rem/1 var(--display); }
.head { padding: clamp(2.5rem, 6vw, 5rem) 0 clamp(2rem, 4vw, 3.5rem); }
.head h1 { max-width: 14em; font-size: clamp(2.5rem, 6vw, 5rem); }
.head p { max-width: 34em; margin-top: 1.25rem; font-size: clamp(1.125rem, 1.6vw, 1.375rem); }
.bays { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 18rem), 1fr)); }
.bay { display: flex; flex-direction: column; padding: 2rem clamp(1.25rem, 3vw, 2.5rem) 3rem; border-left: var(--paint); }
.bay:last-child { border-right: var(--paint); }
@media (max-width: 38rem) { .bay { border-right: var(--paint); } }
.bay h2 { font: 700 1.125rem/1.3 Arial, Helvetica, sans-serif; }
.bay__count { margin: .75rem 0 1.5rem; font: clamp(5rem, 13vw, 10rem)/1 var(--display); }
.bay__count small { margin-left: .35em; font-size: .25em; }
.bay__price { font-size: 1.5rem; font-weight: 700; }
.bay__price small { font-size: 1rem; font-weight: 400; }
.bay form { margin-top: 1.25rem; }
.button { display: inline-block; padding: .75em 1.25em; border: 0; border-radius: .6rem; background: #0f5fd0; color: #fff; font: 700 1rem/1.5 Arial, Helvetica, sans-serif; cursor: pointer; }
.button:hover { background: #0a4aa6; }
.facts { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 16rem), 1fr)); gap: 2rem; padding: clamp(3rem, 6vw, 5rem) 0; }
.facts dt { margin-bottom: .35rem; font-weight: 700; }
.facts dd { color: var(--muted); }
.key { display: block; margin: 2rem 0 0; padding: 1.25rem 0; border-block: var(--paint); font: 700 clamp(1rem, 3.4vw, 2.25rem)/1.3 ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; overflow-wrap: anywhere; user-select: all; }
.steps { max-width: 40rem; padding: clamp(3rem, 6vw, 5rem) 0; }
.steps h2 { font-size: clamp(1.75rem, 3vw, 2.5rem); }
.steps ol { margin: 1.25rem 0; padding-left: 1.25rem; }
.steps li { padding: .25rem 0; }
.foot { padding: 1.5rem 0 3rem; border-top: 1px solid var(--line); color: var(--muted); }
`;

const escape = ( text ) => String( text ).replace( /[&<>"']/g, ( char ) => `&#${ char.charCodeAt( 0 ) };` );

const sites = ( count ) => 1 === count ? '1 site' : count + ' sites';

function page( env, title, body, status = 200 ) {
	const terms = env.TERMS_URL ? ` · <a href="${ escape( env.TERMS_URL ) }">Terms</a>` : '';

	return new Response( `<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>${ escape( title ) } — eingeparkt</title>
<style>${ STYLE }</style>
</head>
<body>
${ body }
<footer class="wrap"><p class="foot">Payment by Stripe${ terms } · Not affiliated with mobile.de.</p></footer>
</body>
</html>`, {
		status,
		headers: {
			'Content-Type': 'text/html; charset=utf-8',
			'Cache-Control': 'no-store',
			'Referrer-Policy': 'no-referrer',
			'X-Content-Type-Options': 'nosniff',
			'Content-Security-Policy': "default-src 'none'; style-src 'unsafe-inline'; font-src 'self'; form-action 'self' https://checkout.stripe.com; frame-ancestors 'none'; base-uri 'none'",
		},
	} );
}

const lot = ( content ) => `<header class="lot"><div class="wrap">
<a class="brand" href="/buy"><span class="sign" aria-hidden="true">P</span>eingeparkt</a>
${ content }
</div></header>`;

function price( plan ) {
	const amount = plan.unit_amount / 100;
	const text   = new Intl.NumberFormat( 'en', {
		style: 'currency',
		currency: plan.currency,
		minimumFractionDigits: Number.isInteger( amount ) ? 0 : 2,
	} ).format( amount );

	return `${ escape( text ) } <small>per ${ escape( plan.recurring.interval ) }${ 'exclusive' === plan.tax_behavior ? ', plus VAT' : '' }</small>`;
}

const bay = ( plan ) => {
	const count = Number( plan.metadata.sites ) || 1;

	return `<section class="bay">
<h2>${ escape( plan.product.name ) }</h2>
<p class="bay__count">${ count }<small>${ 1 === count ? 'site' : 'sites' }</small></p>
<p class="bay__price">${ price( plan ) }</p>
<form method="post" action="/checkout"><input type="hidden" name="plan" value="${ escape( plan.lookup_key ) }"><button class="button">Buy ${ escape( plan.product.name ) }</button></form>
</section>`;
};

export function buyPage( env, plans ) {
	if ( ! plans.length ) {
		return messagePage( env, 'Not on sale yet', 'There is no plan to buy at the moment.', 503 );
	}

	return page( env, 'Licence', lot( `<div class="head">
<h1>One key keeps your site up to date.</h1>
<p>With a licence, new versions of eingeparkt arrive in WordPress like the updates of any other plugin.</p>
</div>
<div class="bays">${ plans.map( bay ).join( '' ) }</div>` ) + `
<main class="wrap"><dl class="facts">
<div><dt>Your key arrives at once</dt><dd>It is shown right after the payment. Paste it under Vehicles → Sync Settings → Licence.</dd></div>
<div><dt>Move it when you like</dt><dd>Deactivate a site to free its place, then use the key on another one.</dd></div>
<div><dt>Nothing stops without it</dt><dd>If a licence ends, sync, vehicle pages and enquiries keep running. Only the updates stop.</dd></div>
</dl></main>` );
}

export function successPage( env, { key, license } ) {
	return page( env, 'Your licence key', lot( `<div class="head">
<h1>Your licence key</h1>
<code class="key">${ escape( key ) }</code>
<p>${ escape( license.plan ) }, for ${ sites( license.sites ) }. Keep this key somewhere safe.</p>
</div>` ) + `
<main class="wrap"><div class="steps">
<h2>Activate it in WordPress</h2>
<ol><li>Go to Vehicles → Sync Settings → Licence.</li><li>Paste the key and click Activate.</li><li>To have updates installed on their own, click <em>Enable auto-updates</em> next to eingeparkt on the Plugins screen.</li></ol>
<p>Invoices, payment method and cancellation are behind <em>Manage subscription</em> on the same screen.</p>
</div></main>` );
}

export function messagePage( env, title, text, status ) {
	return page( env, title, lot( `<div class="head"><h1>${ escape( title ) }</h1><p>${ escape( text ) }</p></div>` ), status );
}
