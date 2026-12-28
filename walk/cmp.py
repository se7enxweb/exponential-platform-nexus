# cmp.py <exp port> <plat port|-> <member 0|1> <out.json> <list.json>... : every readable page on both sides: status, heading, filled blocks, items, images, breadcrumb
import json,sys,re,html,urllib.request,urllib.parse,urllib.error,http.cookiejar,time
from html.parser import HTMLParser
from collections import Counter
from concurrent.futures import ThreadPoolExecutor
ep,pp,mem,out=sys.argv[1:5]
class NR(urllib.request.HTTPRedirectHandler):
    def redirect_request(s,*a): return None
def opener(): return urllib.request.build_opener(NR,urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
O={'e':opener(),'p':opener()}; B={'e':f'http://127.0.0.1:{ep}','p':f'http://127.0.0.1:{pp}'}
def req(k,u,d=None):
    try: r=O[k].open(B[k]+urllib.parse.quote(urllib.parse.unquote(u),safe="/?=&%()"),urllib.parse.urlencode(d).encode() if d else None,timeout=280)
    except urllib.error.HTTPError as e: r=e
    except Exception as e: return 0,str(e),''
    return r.status,r.read().decode('utf8','replace'),r.headers.get('Location') or ''
if mem=='1':
    import os; pw=os.environ['TEST_PW']
    s,t,_=req('e','/user/login'); d=dict(re.findall(r'<input[^>]*type="hidden"[^>]*name="([^"]+)"[^>]*value="([^"]*)"',t)); d.update(Login='testmember',Password=pw,LoginButton='Login'); a=req('e','/user/login',d)[0]; ok='user/logout' in req('e','/')[1]; print('RESULT | member signed in to Exponential |',a,ok)
    if pp!='-':
        s,t,_=req('p','/login'); tok=re.search(r'name="_csrf_token" value="([^"]+)"',t); act=re.search(r'action="([^"]*login_check[^"]*)"',t); print('login page',s,'form',act and act[1],'token',bool(tok))
        s,_,l=req('p',re.sub('^https?://[^/]+','',act[1]) if act else '/login_check',{'_username':'testmember','_password':pw,'_csrf_token':tok[1] if tok else ''})
        c=[k.name for h in O['p'].handlers if hasattr(h,'cookiejar') for k in h.cookiejar]; a=req('p','/user/profile'); print('RESULT | member signed in to the Platform |',s,re.sub('^https?://[^/]+','',l),'| logout link on the front page','logout' in req('p','/')[1],'| cookies',c,'| /user/profile',a[0],a[2][-40:])
V={'img','input','br','hr','meta','link','source','area','wbr','col','embed','track'}
class P(HTMLParser):
    def __init__(s): super().__init__(); s.st=[]; s.b=[]; s.items=[]; s.img=[]; s.h=[]; s.inh=0; s.skip=0
    def handle_starttag(s,t,a):
        a=dict(a); m=re.search(r'ngl-block ngl-(\w+)',a.get('class') or ''); b=None
        if t in('img','iframe','video','svg','form','picture'): [x.__setitem__(1,1) for _,x in s.st if x]
        if t=='img': s.img.append(a.get('src') or a.get('data-src') or '')
        if a.get('data-content-id'): s.items.append(a['data-content-id'])
        if m: b=[m[1].replace('tpl_','twig_'),0]; s.b.append(b)
        if t=='h1': s.inh=1; s.h.append('')
        if t in('script','style'): s.skip=1
        if t not in V: s.st.append((t,b))
    def handle_endtag(s,t):
        if t=='h1': s.inh=0
        if t in('script','style'): s.skip=0
        for i in range(len(s.st)-1,-1,-1):
            if s.st[i][0]==t: del s.st[i:]; break
    def handle_data(s,d):
        if s.skip or not d.strip(): return
        if s.inh: s.h[-1]+=d
        [x.__setitem__(1,1) for _,x in s.st if x]
def look(k,u):
    t=time.time(); s,b,l=req(k,u); p=P(); p.feed(b)
    m=re.search(r'<nav class="breadcrumb-wrapper".*?</nav>',b,re.S)
    return dict(status=s,loc=l,h1=[' '.join(x.split()) for x in p.h][:1],blocks=[x for x,y in p.b if y],items=p.items,images=len(p.img),src=p.img,bc=[' '.join(html.unescape(re.sub('<[^>]+>',' ',x)).split()) for x in re.findall(r'<li.*?</li>',m[0],re.S)] if m else [],time=round(time.time()-t,2),bad=[w for w in('Fatal error','Undefined ','Exception','Warning:') if w in re.sub(r'<(script|style)\b.*?</\1>','',b,flags=re.S)])
J=[]
for f in sys.argv[5:]:
    d=json.load(open(f)); sa=d['siteaccess']
    for n in d['nodes']:
        if n['in'] and n.get('read') and not n['invisible']: J.append((sa,n['id'],n['class'],(n['url'] or '/')))
R={}
def one(j):
    sa,i,c,u=j; pu=u
    if sa=='site': pu=re.sub(r'^/site(?=/|$)','',u) or '/'
    elif not u.startswith('/'+sa): pu='/'+sa+(u if u!='/' else '')
    return f'{sa}:{i}',dict(cls=c,url=pu,e=look('e',pu),p=look('p',pu) if pp!='-' else None)
with ThreadPoolExecutor(3) as x:
    for k,v in x.map(one,J): R[k]=v
json.dump(R,open(out,'w'),ensure_ascii=False)
print('RESULT |',len(R),'pages; Exponential',dict(Counter(v['e']['status'] for v in R.values())),'messages in pages',[(k,v['e']['bad']) for k,v in R.items() if v['e']['bad']][:5])
if pp!='-':
    print('RESULT | Platform',dict(Counter(v['p']['status'] for v in R.values())),'messages in pages',[(k,v['p']['bad']) for k,v in R.items() if v['p']['bad']][:5]); both={k:v for k,v in R.items() if v['e']['status']==v['p']['status']==200}
    print('RESULT | status pairs',dict(Counter((v['e']['status'],v['p']['status']) for v in R.values())))
    for k,v in R.items():
        if v['e']['status']!=v['p']['status']: print('   ',k,v['cls'],v['url'],v['e']['status'],v['e']['loc'][-60:],'|',v['p']['status'],v['p']['loc'][-60:])
    for f in('h1','blocks','items','images','bc'):
        D=[(k,v) for k,v in both.items() if v['e'][f]!=v['p'][f]]; print(f'RESULT | {f}: same {len(both)-len(D)} of {len(both)}'); g={}
        for k,v in D:
            a,b=v['e'][f],v['p'][f]
            key=str((v['cls'],dict(Counter(a)-Counter(b)),dict(Counter(b)-Counter(a)),'ORDER' if Counter(a)==Counter(b) else '')) if f in('blocks','items') else str((v['cls'],a,b)); g.setdefault(key,[]).append(v['url'])
        for q,w in sorted(g.items(),key=lambda z:-len(z[1]))[:12]: print('   ',len(w),q[:260],w[:2])
