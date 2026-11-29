"""HTTP smoke tests against a disposable server, password CIEL_TEST_PASSWORD."""
import os, re, urllib.request, urllib.parse, http.cookiejar, json
base=os.environ.get('CIEL_TEST_URL','http://127.0.0.1:8765/')
opener=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def get(q=''):
    with opener.open(base+q) as r:return r.read().decode(),r.geturl()
def post(q,fields):
    with opener.open(urllib.request.Request(base+q, data=urllib.parse.urlencode(fields).encode())) as r:return r.read().decode(),r.geturl()
def token(html):return re.search(r'name="csrf" value="([a-f0-9]+)"',html)[1]
assert get('?health=1')[0]=='ok'
assert 'Adressage IPv4' in get()[0]
assert 'Distinguer la partie réseau' in get('?page=course&course=adressage-ipv4')[0]
assert '<img loading="lazy"' in get('?page=course&course=adressage-ipv4')[0]
assert '1 résultat(s)' in get('?page=catalog&q=ipconfig')[0]
assert 'page=login' in get('?page=admin')[1]
h,_=get('?page=login'); h,u=post('?page=login',{'csrf':token(h),'action':'login','password':os.environ['CIEL_TEST_PASSWORD']});assert 'page=admin' in u
h,_=get('?page=edit');t=token(h)
f={'csrf':t,'action':'save','id':'test-cours','title':'Cours test','version':'1.0.0','level':'Terminale','category':'Réseaux','status':'draft','fiches[0][id]':'demo','fiches[0][title]':'Démo','fiches[0][body]':'# Démo\n<script>alert(1)</script>\n**Gras**'}
h,u=post('?page=edit',f);assert 'course=test-cours' in u and 'Cours enregistré.' in h
rev=re.search(r'name="expected" value="([a-f0-9]+)"',h)[1]
assert '&lt;script&gt;' in get('?page=course&course=test-cours')[0]
f.update({'original':'test-cours','expected':rev,'status':'published','version':'1.0.1'});h,u=post('?page=edit&course=test-cours',f);assert 'Cours enregistré.' in h
h,_=get('?page=history&course=test-cours');assert '1.0.0' in h and '1.0.1' in h
h,_=post('?page=history&course=test-cours',{'action':'restore_revision','csrf':t,'id':'test-cours','rev':rev});assert 'Révision restaurée.' in h
post('?page=admin',{'action':'logout','csrf':t});assert 'page=login' in get('?page=admin')[1]
try:get('?page=course&course=test-cours');raise AssertionError('draft public')
except urllib.error.HTTPError as e:assert e.code==404
print('HTTP smoke tests passed')
