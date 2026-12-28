# signin.py <kind>: the addresses named in the documentation, and both administrations with an account
import os, re, sys, html, http.cookiejar, urllib.request, urllib.parse, urllib.error
kind = sys.argv[1]; pw = os.environ['TEST_PW']; bad = 0
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(s, *a): return None
class C:
    def __init__(s, port): s.b = f'http://127.0.0.1:{port}'; s.op = urllib.request.build_opener(NR, urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    def req(s, u, d=None):
        try: r = s.op.open(u if u.startswith('http') else s.b + u, urllib.parse.urlencode(d).encode() if d else None, timeout=280)
        except urllib.error.HTTPError as e: r = e
        except OSError as e: return 0, str(e), ''
        return r.status, r.read().decode('utf8', 'replace'), r.headers.get('Location') or ''
def say(what, ok, more=''):
    global bad; bad += not ok; print('RESULT |', what, '|', 'ok' if ok else 'NOT OK', more)
title = lambda t: html.unescape((re.search(r'<title>(.*?)</title>', t, re.S) or ['', ''])[1]).strip()[:80]
e = C(8001)
s, t, l = e.req('/'); say('Exponential front page', s == 200, f'{s} "{title(t)}" {len(t)} bytes')
def cookies(c): return [(k.name[:14], k.path, 'secure' if k.secure else 'plain') for h in c.op.handlers if hasattr(h, 'cookiejar') for k in h.cookiejar]
def code(secret):
    import base64, hmac, hashlib, struct, time
    k = base64.b32decode(secret + '=' * (-len(secret) % 8)); h = hmac.new(k, struct.pack('>Q', int(time.time()) // 30), hashlib.sha1).digest(); o = h[-1] & 15
    return '%06d' % ((struct.unpack('>I', h[o:o + 4])[0] & 0x7fffffff) % 1000000)
def setup(c, t):
    # the setup page of a new installation, filled in as a user does
    form = (re.search(r'<form[^>]*id="tfa-setup-form".*?</form>', t, re.S) or [''])[0]
    sec = re.search(r'name="Secret" value="([^"]+)"', form)
    if not sec: print('   no form'); return 0, t, ''
    print('::add-mask::' + sec[1]); act = re.search(r'action="([^"]+)"', form)
    d = {'Method': 'totp', 'Secret': sec[1], 'Code': code(sec[1]), 'SetupButton': '1'}
    for x in re.findall(r'<input\b[^>]*type="hidden"[^>]*>', form):
        a = dict(re.findall(r'([\w-]+)="([^"]*)"', x)); d.setdefault(a.get('name', ''), a.get('value', ''))
    s, t, l = c.req(re.sub('^https?://[^/]+', '', act[1]), d); print('   setup answered', s, l); return s, t, l
# the account of the installer, and one made for this test; the form is sent with every field it has
for who, w in (('admin', os.environ['ADMIN_PW']), ('testadmin', pw)):
    c = C(8001); s, t, l = c.req('/admin/user/login')
    d = {}
    for x in re.findall(r'<input\b[^>]*>', t):
        a = dict(re.findall(r'([\w-]+)="([^"]*)"', x))
        if a.get('type') == 'hidden' and 'name' in a: d[a['name']] = html.unescape(a.get('value', ''))
    print('login page', s, 'hidden fields', sorted(d), 'cookies', cookies(c))
    d.update(Login=who, Password=w, LoginButton='Login'); act = re.search(r'<form[^>]*action="([^"]*user/login[^"]*)"', t)
    s, t, l = c.req(re.sub('^https?://[^/]+', '', act[1]) if act else '/admin/user/login', d); print('form', act and act[1], 'answer', s, 'goes to', l, 'cookies', cookies(c))
    n = 0
    while l and n < 5: s, t, l = c.req(re.sub('^https?://[^/]+', '', l) or '/'); n += 1; print('   then', s, title(t), l)
    if 'tfa-setup-form' in t:
        s, t, l = setup(c, t); n = 0
        while l and n < 5: s, t, l = c.req(re.sub('^https?://[^/]+', '', l) or '/'); n += 1; print('   then', s, title(t), l)
    for u in ('/admin/content/dashboard', '/admin/setup/cache'):
        s2, t2, l2 = c.req(u); print('  ', u, s2, title(t2), l2, 'logout link', 'user/logout' in t2)
    say('Exponential administration, signed in as ' + who, s2 == 200 and 'user/logout' in t2, f'{s2} "{title(t2)}"')
if kind != 'exponential':
    p = C(8002); base = '/adminui' if kind == 'nexus' else '/admin'
    for u in ['/', '/health', '/hiit', '/workout', '/bold', '/bold_ger', base + '/login'] + (['/legacy_admin/login'] if kind == 'legacy' else []):
        s, t, l = p.req(u); want = 302 if u.startswith('/legacy') else 200; say('Platform ' + u, s == want, f'{s} "{title(t)}" {l[:80]}')
    # every test account at every address: the answer of the form, then the page behind it
    import json
    for n, who in enumerate(('testadmin', 'testadmin2', 'testmember'), 1):
        for letter, form, page in (('a', base + '/login', base + '/dashboard'), ('b', '/login', base + '/dashboard'), ('c', '', base + '/dashboard')):
            c = C(8002)
            if form:
                s, t, l = c.req(form); tok = re.search(r'name="_csrf_token" value="([^"]+)"', t); act = re.search(r'action="([^"]*login_check[^"]*)"', t)
                s, t, l = c.req(re.sub('^https?://[^/]+', '', act[1]) if act else form + '_check', {'_username': who, '_password': pw, '_csrf_token': tok[1] if tok else ''})
            else:
                q = urllib.request.Request(c.b + '/api/ibexa/v2/user/sessions', json.dumps({'SessionInput': {'login': who, 'password': pw}}).encode(), {'Content-Type': 'application/vnd.ibexa.api.SessionInput+json', 'Accept': 'application/vnd.ibexa.api.Session+json'})
                try: s = c.op.open(q, timeout=280).status
                except urllib.error.HTTPError as x: s = x.code
                l = ''
            s2, t2, l2 = c.req(page); print('RESULT | account case', f'{n}{letter}', '|', s, re.sub('^https?://[^/]+', '', l), '|', s2, re.sub('^https?://[^/]+', '', l2), title(t2)[:30])
            if n == 1 and letter == 'a':
                adm = c
                for u in ('/', '/section/list'): x = c.req(base + u); print('  ', base + u, x[0], title(x[1]), x[2][:80])
                say('Platform administration', s2 == 200, f'{s} then {s2}')
    if kind == 'nexus': s, t, l = adm.req('/nglayouts/app'); say('layout editor of the Platform', s == 200, f'{s} "{title(t)}"')
sys.exit(1 if bad else 0)
