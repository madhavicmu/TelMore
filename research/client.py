import json, urllib.request, urllib.parse

def generate(base, mode, word, noun_class=None):
    p={'mode':mode,'word':word}
    if noun_class is not None: p['class']=str(noun_class)
    with urllib.request.urlopen(base.rstrip('/')+'/api.php?'+urllib.parse.urlencode(p),timeout=15) as r: return json.load(r)
