# dash.py <what> <expected status>: signs in to the administration and opens pages of it. Account in DASH_USER, DASH_PW
import http.cookiejar, os, re, sys, urllib.error, urllib.parse, urllib.request
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(s, *a): return None
o = urllib.request.build_opener(NR, urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def req(u, d=None):
    try: r = o.open('http://127.0.0.1:8003' + u, urllib.parse.urlencode(d).encode() if d else None, timeout=280)
    except urllib.error.HTTPError as e: r = e
    return r.status if hasattr(r, 'status') else r.code, r.read().decode('utf-8', 'replace')
B = os.environ.get('DASH_BASE', '/admin')
s, t = req(B + '/login'); tok = re.search(r'name="_csrf_token" value="([^"]+)"', t)
s, t = req(B + '/login_check', {'_username': os.environ['DASH_USER'], '_password': os.environ['DASH_PW'], '_csrf_token': tok[1] if tok else ''})
got = {u: req(u)[0] for u in (B + '/dashboard', B + '/section/list', B + '/contenttypegroup/list', B + '/view/content/1/full/1/2')}
ok = got[B + '/dashboard'] == int(sys.argv[2]); print('RESULT | dashboard,', sys.argv[1], '|', 'as expected' if ok else 'NOT as expected', got)
sys.exit(0 if ok else 1)
