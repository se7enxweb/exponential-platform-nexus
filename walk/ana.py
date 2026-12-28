import json,re,sys
from collections import Counter
R=json.load(open(sys.argv[1])); b={k:v for k,v in R.items() if v['p'] and v['e']['status']==v['p']['status']==200}
n=lambda l:[x.replace('ibexa_','exp_') for x in l]
print('blocks same (component names of the Platform mapped)',sum(n(v['e']['blocks'])==n(v['p']['blocks']) for v in b.values()),'of',len(b)); [print('  ',v['url'],Counter(n(v['e']['blocks']))-Counter(n(v['p']['blocks'])),Counter(n(v['p']['blocks']))-Counter(n(v['e']['blocks']))) for v in b.values() if n(v['e']['blocks'])!=n(v['p']['blocks'])]
print('item count same',sum(len(v['e']['items'])==len(v['p']['items']) for v in b.values())); [print('  ',v['url'],len(v['e']['items']),len(v['p']['items'])) for v in b.values() if len(v['e']['items'])!=len(v['p']['items'])]
C=Counter(); ex={}
for v in b.values():
    base=lambda s:re.sub(r'\.[a-z]+$','',re.sub(r'.*/','',s.split('?')[0]))
    d=Counter(map(base,v['e']['src']))-Counter(map(base,v['p']['src'])); e=Counter(map(base,v['p']['src']))-Counter(map(base,v['e']['src']))
    if sum(d.values())-sum(e.values()):
        full={base(s):s for s in v['e']['src']}
        for q,c in d.items(): C[q]+=1; ex.setdefault(q,(v['url'],full[q]))
for q,c in C.most_common(25): print(c,q[:60],ex[q])
