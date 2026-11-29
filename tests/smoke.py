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
assert 'page=login' in get()[1]
h,_=get('?page=login'); h,u=post('?page=login',{'csrf':token(h),'action':'login','username':'admin','password':os.environ['CIEL_TEST_PASSWORD']});assert 'page=admin' in u
assert 'Adressage IPv4' in get()[0]
assert 'Distinguer la partie réseau' in get('?page=course&course=adressage-ipv4')[0]
assert '1 résultat(s)' in get('?page=catalog&q=ipconfig')[0]
h,_=get('?page=edit');t=token(h)
f={'csrf':t,'action':'save','id':'test-cours','title':'Cours test','version':'1.0.0','level':'Terminale','category':'Réseaux','status':'draft','fiches[0][id]':'demo','fiches[0][title]':'Démo','fiches[0][body]':'# Démo\n<script>alert(1)</script>\n**Gras**'}
h,u=post('?page=edit',f);assert 'course=test-cours' in u and 'Cours enregistré.' in h
rev=re.search(r'name="expected" value="([a-f0-9]+)"',h)[1]
assert '&lt;script&gt;' in get('?page=course&course=test-cours')[0]
f.update({'original':'test-cours','expected':rev,'status':'published','version':'1.0.1'});h,u=post('?page=edit&course=test-cours',f);assert 'Cours enregistré.' in h
h,_=get('?page=history&course=test-cours');assert '1.0.0' in h and '1.0.1' in h
h,_=post('?page=history&course=test-cours',{'action':'restore_revision','csrf':t,'id':'test-cours','rev':rev});assert 'Révision restaurée.' in h
post('?page=admin',{'action':'logout','csrf':t});assert 'page=login' in get('?page=admin')[1]
assert 'page=login' in get('?page=course&course=test-cours')[1]
print('HTTP smoke tests passed')
h,_=get('?page=login');post('?page=login',{'csrf':token(h),'action':'login','username':'admin','password':os.environ['CIEL_TEST_PASSWORD']})
h,_=get('?page=users');t=token(h)
post('?page=users',{'csrf':t,'action':'user_save','create':'1','username':'eleve01','password':'ReaderPassword123','role':'reader','active':'1'})
post('?page=users',{'csrf':t,'action':'logout'})
h,_=get('?page=login');post('?page=login',{'csrf':token(h),'action':'login','username':'eleve01','password':'ReaderPassword123'})
assert 'Adressage IPv4' in get()[0]
assert 'page=login' in get('?page=edit')[1]
try:get('?page=users');raise AssertionError('reader users')
except urllib.error.HTTPError as e:assert e.code==403
h,_=get();t=token(h);post('',{'csrf':t,'action':'logout'})
try:get('?course=adressage-ipv4&asset=images/schema.svg');raise AssertionError('guest asset')
except urllib.error.HTTPError as e:assert e.code==401
print('Reader and guest checks passed')
