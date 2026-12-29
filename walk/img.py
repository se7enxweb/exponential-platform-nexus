# img.py <exp port> <plat port> <cmp json>: every image address of the compared pages is asked for once on its side: status and type
import json,sys,re,html,urllib.request,urllib.parse,urllib.error
from collections import Counter,defaultdict
from concurrent.futures import ThreadPoolExecutor
ep,pp,f=sys.argv[1:4]; R=json.load(open(f)); B={'e':f'http://127.0.0.1:{ep}','p':f'http://127.0.0.1:{pp}'}
W=defaultdict(list); empty=Counter(); far=Counter()
for v in R.values():
    for k in 'ep':
        for s in v[k]['src']:
            s=html.unescape(s)
            if not s: empty[k]+=1
            elif s.startswith('data:'): pass
            elif re.match(r'(https?:)?//',s) and '127.0.0.1' not in s: far[k,urllib.parse.urlparse(s).netloc]+=1
            else: W[k,re.sub(r'^https?://[^/]+','',s)].append(v['url'])
def ask(j):
    k,u=j
    try: r=urllib.request.urlopen(B[k]+urllib.parse.quote(urllib.parse.unquote(u),safe='/?=&%'),timeout=120); b=r.read(); return j,r.status,(r.headers.get('Content-Type') or '').split(';')[0],len(b)
    except urllib.error.HTTPError as e: return j,e.code,'',0
    except Exception as e: return j,0,str(e)[:60],0
with ThreadPoolExecutor(3) as x: A=list(x.map(ask,W))
for k,n in(('e','Exponential'),('p','Platform')):
    L=[a for a in A if a[0][0]==k]; bad=[a for a in L if a[1]!=200 or not a[2].startswith('image/') or not a[3]]
    print('RESULT |',n,len(L),'image files;',len(bad),'not delivered; empty addresses',empty[k],'; other hosts',{h:c for (q,h),c in far.items() if q==k})
    for (q,u),s,t,l in bad[:25]: print('   ',s,t,l,u[:130],W[q,u][:2])
