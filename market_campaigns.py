"""Distinct service pages for two audiences in a worldwide engineering practice."""
import html
import json

PAGES = [
    dict(slug='canada', audience='Canadian fintech teams', area='Canada', area_type='Country',
         title='Fintech Software Development for Canada',
         description='Remote fintech architecture and software development for Canadian teams. CAD and multicurrency ledgers, payment APIs, reconciliation and platform modernization.',
         heading='Fintech engineering<br>for Canadian teams.',
         intro='Build a clearer route from customer funding to settlement and reconciliation. I help Canadian founders, remittance operators and engineering teams review, modernize and deliver payment software as part of my worldwide remote practice.',
         problem='Make the CAD view explain the underlying money movement.',
         explanation='A customer can see a successful transfer while finance is still matching funding, provider fees and settlement evidence. The engineering task is to connect those views through durable transaction references, explicit states and reproducible accounting. Start with the workflow that creates the most uncertainty for your team.',
         cards=[
             ('CAD and multicurrency ledgers', 'Keep each currency, conversion leg, fee and partner position explicit. A CAD reporting view should be traceable to the original entries and your agreed valuation policy. Build reconciliation and exception ownership alongside the balance display.', '/work/multicurrency-ledger.html', 'See the ledger architecture project'),
             ('Payment APIs and partner onboarding', 'Define how funding, payout and callback messages change a transaction. Give your team a repeatable provider adapter, stable references, duplicate protection, documented failure states and integration acceptance checks.', '/work/pingmoney.html', 'Explore payment API contributions'),
             ('Modernization without losing financial history', 'Map the current platform before replacing it. Identify transaction boundaries, queue behaviour, database constraints and rollout dependencies. Agree a phased delivery plan with reconciliation checks and a practical recovery route.', '/work/masterremit.html', 'Read the remittance platform experience'),
             ('Recovery and operational readiness', 'Test what happens when local application state and external transfers disagree. Recovery needs provider evidence, an operator decision path and duplicate-payout controls before normal processing resumes.', '/blog/payment-recovery-financial-truth.html', 'Read the payment recovery article'),
         ],
         example='A useful first review: take one CAD-funded cross-border transfer and follow the quote, funding evidence, payout reference, fees and reconciled outcome. List every point where operations needs a manual explanation. That list becomes a concrete delivery backlog.',
         faq=('Do I need to replace my existing platform?', 'No. An engagement can focus on a defined API integration, ledger or reconciliation problem, performance bottleneck, architecture review or phased modernization alongside your team.'),
         brief='Your product stage, CAD and destination currencies, current platform, payment partners and the workflow you need to improve.'),
    dict(slug='africa', audience='Teams building African payment corridors', area='Africa', area_type='Continent',
         title='Fintech & Remittance Development for Africa',
         description='Remote fintech and remittance engineering for African payment corridors: provider APIs, bank and wallet payouts, FX, settlement evidence and reconciliation.',
         heading='Payment engineering<br>for African corridors.',
         intro='Connect payment partners to a dependable operational flow. I collaborate remotely with teams building across Nigeria, Ghana, Kenya, South Africa and other African markets, while welcoming projects worldwide.',
         problem='A provider response is the start of an operational story.',
         explanation='Bank, wallet and settlement providers can report different stages at different times. Your platform needs to explain what is funded, what is pending, what can be retried and what has reached the recipient. Design around each corridor’s actual partners and evidence rather than treating every payout method as interchangeable.',
         cards=[
             ('Provider connectivity that can grow', 'Use clear adapters for collection, bank and mobile-wallet partners. Preserve the original transaction identity across callbacks, polling and support tools. Define status mappings and provider-specific acceptance checks before adding the next partner.', '/blog/reusable-payment-connectivity.html', 'Read the payment connectivity article'),
             ('Controlled payout recovery', 'A timeout does not prove that a transfer failed. Check external status before retrying or switching partners, preserve the financial evidence and give operations a controlled exception route. Build the recovery path with the successful path.', '/work/payment-control-layer.html', 'Explore payment orchestration architecture'),
             ('Settlement through to local payout', 'For a proposed stablecoin corridor, review liquidity, conversion, custody boundaries and local delivery evidence together. My Stellar/Soroban work is identified as architecture and testnet experience; production partner coverage must be established for your project.', '/blog/stellar-usdc-settlement-local-payout.html', 'Read the settlement and Lagos payout example'),
             ('FX, cost and reconciliation', 'Connect the customer quote with provider costs, funding timing and the final payout outcome. Make differences visible to finance and operations, with ownership for unresolved cases. Compare the whole delivery cost when reviewing corridor performance.', '/blog/lower-remittance-costs-viable-margin.html', 'Explore remittance cost and margin'),
         ],
         example='A useful first review: choose one sending-to-receiving corridor, map the collection and payout partners, and walk through a delayed transfer. Agree which evidence confirms delivery, which conditions permit recovery and who owns the reconciliation exception.',
         faq=('Can we start with one country or payment partner?', 'Yes. Define one corridor and its collection, payout and settlement dependencies. Prove the lifecycle and operational controls before extending the same design to additional partners or markets.'),
         brief='Your sending and receiving countries, currencies, bank or wallet partners, product stage and current payout or reconciliation bottleneck.'),
]
PATHS = ['/fintech-development-' + p['slug'] + '.html' for p in PAGES]


def render(out, head, nav, footer, btn):
    h = html.escape
    for p, path in zip(PAGES, PATHS):
        service = {'@context': 'https://schema.org', '@type': 'Service',
                   '@id': 'https://bkpandey.com' + path + '#service',
                   'url': 'https://bkpandey.com' + path, 'name': p['title'],
                   'description': p['description'],
                   'provider': {'@id': 'https://bkpandey.com/resume.html#person'},
                   'areaServed': {'@type': p['area_type'], 'name': p['area']},
                   'serviceType': ['Fintech software development', 'Payment API integration', 'Technical architecture review'],
                   'availableChannel': {'@type': 'ServiceChannel', 'serviceUrl': 'https://bkpandey.com/#contact'}}
        cards = ''.join(f'<article class="market-card"><h3>{h(title)}</h3><p>{h(copy)}</p><a class="text-link" href="{link}">{h(label)} ↗</a></article>' for title, copy, link, label in p['cards'])
        body = f'''<main id="main"><section class="page-hero" id="top"><div class="container">
<div class="breadcrumb"><a href="/">Home</a><span>/</span><a href="/international-fintech-development.html">Global services</a><span>/</span><span>{h(p['area'])}</span></div>
<p class="eyebrow">18+ years of engineering / Worldwide remote collaboration</p>
<h1>{p['heading']}</h1><p class="lead">{h(p['intro'])}</p>
<div class="market-actions">{btn('Discuss your engineering brief', '/#contact', True)}{btn('Read my professional profile', '/resume.html')}</div>
</div></section><section class="section container"><div class="section-head"><div><p class="eyebrow">{h(p['audience'])}</p><h2>{h(p['problem'])}</h2></div><p>{h(p['explanation'])}</p></div><div class="market-grid">{cards}</div></section>
<section class="section market-section"><div class="container"><div class="section-head"><div><p class="eyebrow">Start with evidence</p><h2>One workflow.<br>A concrete next step.</h2></div><p>{h(p['example'])}</p></div>
<ol class="market-process"><li><strong>Share the workflow.</strong><span>Describe the product, partners and engineering problem. Use anonymized examples in the review.</span></li><li><strong>Agree the scope.</strong><span>Define the architecture, implementation or review deliverables, dependencies, working hours and acceptance checks together.</span></li><li><strong>Validate the outcome.</strong><span>Trace successful and failed cases through the system, document unresolved risks and give your team an operational handover.</span></li></ol></div></section>
<section class="section container"><div class="market-faq"><h2>Working together.</h2><details><summary>{h(p['faq'][0])}</summary><p>{h(p['faq'][1])}</p></details><details><summary>Where are you based?</summary><p>I am based in Chandigarh, India, and collaborate remotely with teams worldwide. We agree communication and working hours around the engagement. This page describes a service audience, not a local office.</p></details><details><summary>Can you help with Web3 or AI integration?</summary><p>Yes. My portfolio includes Stellar/Soroban and payment control architecture, alongside Circle/USDC, Ripple, Polygon, Base, LLM and agentic workflow capabilities. We define the required evidence, permissions and operational controls for the specific use case.</p></details></div>
<div class="market-cta"><p class="eyebrow">Bring your engineering problem</p><h2>Tell me what<br>needs to work better.</h2><p>{h(p['brief'])} Keep passwords, customer records and confidential documents out of the initial enquiry.</p>{btn('Send a project enquiry', '/#contact', True)}<a class="text-link" href="https://www.linkedin.com/in/brajkishorpandey/" target="_blank" rel="noopener noreferrer">Connect on LinkedIn ↗</a></div>
<p class="market-note">Software engineering and technical architecture services. Your business and designated compliance teams own provider selection, commercial agreements and launch approvals. Project descriptions reflect my contributions; architecture and testnet work are labeled separately. <a href="/international-fintech-development.html">Explore my worldwide services ↗</a></p></section></main>'''
        markup = head(p['title'], p['description'], path).replace('</head>', '<link rel="stylesheet" href="/assets/css/international.css"><script type="application/ld+json">' + json.dumps(service).replace('<', '\\u003c') + '</script></head>')
        (out / path.lstrip('/')).write_text(markup + nav() + body + footer())
