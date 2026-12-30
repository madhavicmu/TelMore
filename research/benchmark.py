"""Build prompts and score externally collected model predictions, no API keys needed."""
import argparse,json
from client import generate
p=argparse.ArgumentParser();s=p.add_subparsers(dest='cmd',required=True)
b=s.add_parser('build');b.add_argument('url');b.add_argument('lemmas');b.add_argument('output')
b=s.add_parser('score');b.add_argument('reference');b.add_argument('predictions');a=p.parse_args()
def load(path):
    with open(path,encoding='utf8') as f:return [json.loads(x) for x in f if x.strip()]
if a.cmd=='build':
    with open(a.output,'w',encoding='utf8') as f:
        for i,item in enumerate(load(a.lemmas)):
            r=generate(a.url,item['mode'],item['word'],item.get('class'))
            for row in r['rows']:
                if not row['forms']:continue
                q={'id':f'{i}:{row["key"]}','prompt':f'Give one Telugu {r["mode"]} form in original Om Roman transliteration for {r["word"]}, class {r["class"]}, grammatical category {row["label"]}. Return only the form.','accepted':row['forms']}
                f.write(json.dumps(q,ensure_ascii=False)+'\n')
else:
    ref=load(a.reference);pred={x['id']:x['prediction'] for x in load(a.predictions)}
    hits=sum(str(pred.get(x['id'],'')).strip() in x['accepted'] for x in ref)
    print(json.dumps({'correct':hits,'total':len(ref),'missing':sum(x['id'] not in pred for x in ref),'exact_match':hits/len(ref) if ref else None,'reference':'unvalidated generator output'}))
