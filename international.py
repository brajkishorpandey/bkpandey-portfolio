"""Visible international service offering; no local-office or licensing claims."""
import html
import json

PATH = '/international-fintech-development.html'
TITLE = 'Global Fintech Development'
DESCRIPTION = ('Global fintech, remittance, Web3 and AI engineering for teams worldwide. '
               'Explore payment expertise across Africa, Europe, the UK and Canada.')
REGIONS = [
    ('nigeria', 'Nigeria', 'NG', 'Trace every transfer to the recipient.',
     'Build collection and payout integrations with durable payment references, clear provider statuses, safe retries and reconciliation. For corridors paying out in naira, connect settlement evidence with the local payout outcome.',
     '/blog/stellar-usdc-settlement-local-payout.html', 'Read the Lagos payout example'),
    ('ghana', 'Ghana', 'GH', 'Connect payment partners without losing the ledger.',
     'Design bank and mobile-wallet provider adapters, multicurrency quotes and operational tools around one transaction lifecycle. Match payout evidence and provider statements to the ledger so finance and support can explain exceptions.',
     '/work/multicurrency-ledger.html', 'Explore multicurrency ledger architecture'),
    ('kenya', 'Kenya', 'KE', 'Keep bank and wallet flows recoverable.',
     'Bring collection, bank payout and mobile-wallet integrations into a controlled workflow. Handle asynchronous callbacks, delayed confirmations, queued jobs and operator review while keeping original payment identities intact.',
     '/blog/payment-recovery-financial-truth.html', 'Read the payment recovery checklist'),
    ('south-africa', 'South Africa', 'ZA', 'Make funding, FX and settlement explainable.',
     'Connect provider APIs, quote validity, liquidity checks and settlement tracking to operational dashboards. Compare the full cost of delivery and reconcile expected costs against actual provider outcomes.',
     '/blog/lower-remittance-costs-viable-margin.html', 'Compare full remittance delivery costs'),
    ('uk', 'United Kingdom', 'GB', 'Build a reliable sending-side platform.',
     'Support UK-based product and engineering teams with remittance applications, partner integrations, transaction monitoring workflows and delivery controls. Translate the requirements agreed by your compliance and operations teams into testable software.',
     '/work/masterremit.html', 'View remittance platform experience'),
    ('europe', 'Europe', None, 'Separate corridor growth from provider complexity.',
     'Build modular payment services for teams expanding across European and international corridors. Keep currency handling, provider adapters, approval rules and reconciliation explicit as collection and payout partners change.',
     '/blog/reusable-payment-connectivity.html', 'Explore reusable payment connectivity'),
    ('canada', 'Canada', 'CA', 'Connect customer experience with financial operations.',
     'Help Canadian teams build and modernize customer applications, CAD and multicurrency funding workflows, remittance APIs and business dashboards. Trace each instruction through partner processing, accounting and reconciliation.',
     '/work/payment-control-layer.html', 'Explore controlled payment orchestration'),
]


def schema():
    areas = [{'@type': 'Place', 'name': 'Worldwide'},
             {'@type': 'Continent', 'name': 'Africa'}]
    for _, name, code, *_ in REGIONS:
        area = {'@type': 'Country' if code else 'Continent', 'name': name}
        if code:
            area['identifier'] = code
        areas.append(area)
    service = {'@context': 'https://schema.org', '@type': 'Service',
               '@id': 'https://bkpandey.com' + PATH + '#service',
               'name': 'Global fintech and remittance software development',
               'url': 'https://bkpandey.com' + PATH, 'description': DESCRIPTION,
               'provider': {'@id': 'https://bkpandey.com/resume.html#person'},
               'serviceType': ['Fintech software development', 'Remittance software development',
                               'Payment API integration', 'Web3 and blockchain integration',
                               'AI, LLM and agentic workflow development'],
               'areaServed': areas,
               'availableChannel': {'@type': 'ServiceChannel',
                                    'serviceUrl': 'https://bkpandey.com/#contact'}}
    return '<script type="application/ld+json">' + json.dumps(service).replace('<', '\\u003c') + '</script>'


def teaser():
    return ('<section class="section" id="international"><div class="container">'
            '<div class="section-head"><div><p class="eyebrow">Engineering across borders</p>'
            '<h2>Global collaboration.<br>Local payment understanding.</h2></div>'
            '<p>Remote fintech, remittance, Web3 and AI collaboration for teams worldwide. '
            'Explore selected market contexts in Africa, including Nigeria, Ghana, Kenya and '
            'South Africa, plus the UK, Europe and Canada.</p></div>'
            '<div class="market-actions"><a class="btn" href="' + PATH + '">Explore global services ↗</a>'
            '<a class="btn" href="/fintech-development-canada.html">For Canadian teams ↗</a>'
            '<a class="btn" href="/fintech-development-africa.html">For African corridors ↗</a></div></div></section>')


def render(out, head, nav, footer, btn):
    h = html.escape
    cards = ''.join(
        f'<article class="market-card" id="{slug}"><p class="eyebrow">{h(name)}</p>'
        f'<h3>{h(title)}</h3><p>{h(copy)}</p><a class="text-link" href="{link}">{h(label)} ↗</a></article>'
        for slug, name, _, title, copy, link, label in REGIONS)
    market_links = ''.join(f'<a href="#{slug}">{h(name)}</a>' for slug, name, *_ in REGIONS)
    body = '''<main id="main"><section class="page-hero" id="top"><div class="container">
<div class="breadcrumb"><a href="/">Home</a><span>/</span><span>Global services</span></div>
<p class="eyebrow">18+ years of engineering / Worldwide collaboration</p>
<h1>Global fintech engineering.<br><span class="green">Built around<br>your business.</span></h1>
<p class="lead">I collaborate with founders, remittance operators and product teams worldwide, turning complex payment workflows into clear, maintainable software. Work with me on payment APIs, ledgers, reconciliation, Web3 integrations and AI-assisted operations.</p>
<div class="market-actions">''' + btn('Discuss your project', '/#contact', True) + btn('View my work', '/#work') + '''</div>
<nav class="market-links" aria-label="Explore selected market contexts">''' + market_links + '''</nav></div></section>
<section class="section container"><div class="section-head"><div><p class="eyebrow">The work</p><h2>Build the whole<br>payment lifecycle.</h2></div><p>From customer funding to the recipient’s payout, and from the first integration to daily operations.</p></div>
<div class="market-grid">
<article class="market-card"><p class="eyebrow">Payments &amp; remittance</p><h3>APIs that operations can trust.</h3><p>Provider adapters, transaction states, callbacks, idempotency, safe retry policies, FX quotes, wallet services, double-entry ledgers and reconciliation tools.</p><a class="text-link" href="/work/nairagram.html">Explore my fintech contributions ↗</a></article>
<article class="market-card"><p class="eyebrow">Web3 &amp; blockchain</p><h3>Connect settlement to delivery.</h3><p>Architecture and integrations involving Stellar/Soroban, Circle/USDC, Ripple/XRP Ledger, Polygon and Base. Evaluate funding, liquidity, custody boundaries, payout evidence and recovery alongside the on-chain transaction.</p><a class="text-link" href="/work/stellar-remittance.html">View Web3 architecture work ↗</a></article>
<article class="market-card"><p class="eyebrow">AI, LLMs &amp; agentic AI</p><h3>Useful automation with clear controls.</h3><p>LLM integrations, conversational workflows and AI agents with scoped API tools, human approval for consequential actions and an audit trail. Connect automation to real operational workflows and measurable outcomes.</p><a class="text-link" href="/work/payment-control-layer.html">Explore agentic payment workflows ↗</a></article>
<article class="market-card"><p class="eyebrow">Engineering leadership</p><h3>A practical route from review to release.</h3><p>Architecture reviews, platform modernization, delivery planning, production readiness, cloud operations and hands-on collaboration with your existing team.</p><a class="text-link" href="/resume.html">Read my professional profile ↗</a></article></div></section>
<section class="section market-section"><div class="container"><div class="section-head"><div><p class="eyebrow">Selected market contexts</p><h2>Worldwide reach.<br>Your corridor context.</h2></div><p>I welcome projects from businesses around the world. The markets below illustrate payment and engineering needs in Africa, the UK, Europe and Canada. Every engagement starts with your business model, partners and operational requirements, with an agreed scope and working hours.</p></div><div class="market-grid">''' + cards + '''</div>
<p class="market-note">Provider coverage, supported rails, legal requirements and launch approvals depend on your business and chosen partners. I provide software engineering and technical architecture; your designated business, compliance and legal teams own the relevant approvals.</p></div></section>
<section class="section container"><div class="section-head"><div><p class="eyebrow">How we start</p><h2>Bring the problem.<br>Leave with a clear next step.</h2></div></div>
<ol class="market-process"><li><strong>Map the corridor.</strong><span>Share your operating country, sending and receiving currencies, collection and payout partners, and current bottleneck.</span></li><li><strong>Review the evidence.</strong><span>Walk through architecture, transaction states, incidents, provider contracts and reconciliation examples that your team can share.</span></li><li><strong>Agree the delivery.</strong><span>Define the scope, deliverables, dependencies, acceptance checks and collaboration schedule before implementation.</span></li></ol>
<div class="market-faq"><h2>Before we talk.</h2><details><summary>Do you work with clients worldwide?</summary><p>Yes. I collaborate remotely with teams around the world. We agree the scope, communication schedule and delivery requirements around your business and project.</p></details><details><summary>Can you work with our existing engineering team?</summary><p>Yes. The engagement can focus on an architecture review, a specific integration, platform modernization, hands-on implementation or technical leadership alongside your team.</p></details><details><summary>Can we start with one payment corridor?</summary><p>Yes. Start with a defined collection and payout flow, prove its transaction controls and reconciliation, then use the evidence to plan expansion.</p></details><details><summary>What should I include in an enquiry?</summary><p>Your country, company or project, target corridor, current technology, relevant payment partners and the engineering problem you want to solve. Keep passwords, customer records and other confidential data out of the contact form.</p></details></div>
<div class="market-cta"><p class="eyebrow">Let’s make the next move clear</p><h2>Building or scaling a<br>fintech product?</h2><p>Wherever your team operates, tell me what you are building and what needs to work better.</p>''' + btn('Start a conversation', '/#contact', True) + '''<a class="text-link" href="https://www.linkedin.com/in/brajkishorpandey/" target="_blank" rel="noopener noreferrer">Connect on LinkedIn ↗</a></div></section></main>'''
    body = body.replace('<nav class="market-links"', '<div class="market-actions"><a class="btn" href="/fintech-development-canada.html">Engineering for Canada ↗</a><a class="btn" href="/fintech-development-africa.html">Engineering for Africa ↗</a></div><nav class="market-links"', 1)
    markup = head(TITLE, DESCRIPTION, PATH).replace('</head>', '<link rel="stylesheet" href="/assets/css/international.css">' + schema() + '</head>')
    (out / PATH.lstrip('/')).write_text(markup + nav() + body + footer())
