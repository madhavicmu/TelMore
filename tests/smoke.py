import json, sys, urllib.request, urllib.parse, urllib.error
base=sys.argv[1].rstrip('/')+'/'
def request(params, expected=200, method='GET'):
    url=base+'api.php?'+urllib.parse.urlencode(params)
    try: r=urllib.request.urlopen(urllib.request.Request(url,method=method),timeout=15)
    except urllib.error.HTTPError as e: r=e
    with r:
        assert r.status==expected,(url,r.status,expected)
        return json.load(r)
for cls,word in [('1',"vaad'u"),('2','pustakamu'),('3','puli'),('3.1',"chiit'i"),('3.2',"kood'u"),('3.3','mullu'),('3.4','niiru'),('3.5','cheyyi'),('3.6','cheinu'),('3.8','kaalu')]:
    d=request(dict(mode='noun',word=word,**{'class':cls})); assert str(d['class'])==cls and d['rows']; assert all(isinstance(x['forms'],list) for x in d['rows']); print('PASS noun',cls,word,len(d['rows']))
for word in ["vinut'a","kooyut'a","geluchut'a","aad'ut'a"]:
    d=request(dict(mode='verb',word=word)); assert d['rows']; print('PASS verb',word,d['class'],len(d['rows']))
for p in [{},{'mode':'noun','word':'puli','class':'3.7'},{'mode':'noun','word':'puli;id','class':'3'},{'mode':'verb','word':'puli'},{'mode':'noun','word[]':'puli','class':'3'}]: request(p,400)
request({},405,'POST')
for path in ['','api.html','TelMore.pdf']:
    with urllib.request.urlopen(base+path,timeout=15) as r: assert r.status==200
for path in ['engine/generate.pl','common.php']:
    try: urllib.request.urlopen(base+path,timeout=15)
    except urllib.error.HTTPError as e: assert e.code in (403,404)
    else: raise AssertionError('Private file accessible: '+path)
print('PASS HTTP, validation, private files')
a=request({'mode':'noun','word':'puli','class':'3'}); b=request({'mode':'noun','word':'పులి','class':'3'}); assert a==b and a['word_telugu']=='పులి'; assert any('పులికి' in x['forms_telugu'] for x in a['rows'])
for fmt in ['json','csv','tsv']:
    payload=json.dumps({'items':[{'mode':'noun','word':'puli','class':'3'}],'format':fmt}).encode()
    with urllib.request.urlopen(urllib.request.Request(base+'batch.php',data=payload,headers={'Content-Type':'application/json'}),timeout=60) as r:
        body=r.read(); assert body and (json.loads(body)['results'][0]['rows'] if fmt=='json' else b'puliki' in body)
for path in ['openapi.json','examples.tsv','batch.php']:
    with urllib.request.urlopen(base+path,timeout=15) as r: assert r.status==200
print('PASS experimental Unicode example, batch JSON/CSV/TSV and documentation')
