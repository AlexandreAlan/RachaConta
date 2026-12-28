"""Fluxo completo por HTTP. Uso: python3 tests/fluxo.py http://127.0.0.1:8080  (cria contas de teste)"""
import http.cookiejar, re, secrets, sys, urllib.error, urllib.parse, urllib.request
BASE = sys.argv[1].rstrip('/')
n = 0
def ok(cond, caso):
    global n; n += 1
    if not cond: sys.exit(f'FALHOU: {caso}')
class Pessoa:
    def __init__(s): s.j = http.cookiejar.CookieJar(); s.o = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(s.j)); s.url = s.html = ''; s.status = 0
    def ir(s, p, d=None):
        try: r = s.o.open(BASE + p, urllib.parse.urlencode(d, True).encode() if d is not None else None, timeout=15)
        except urllib.error.HTTPError as e: r = e
        s.status, s.url, s.html = r.status, r.url, r.read().decode(); return s
    def post(s, p, **d):
        s.ir(p); m = re.search(r'name="csrf" value="(\w+)"', s.html)
        return s.ir(p, {'csrf': m[1] if m else '', **{k.replace('quem', 'quem[]'): v for k, v in d.items()}})
x = secrets.token_hex(4); senha = secrets.token_urlsafe(12)
def nova(nome): 
    p = Pessoa(); p.email = f'{nome.lower()}-{x}@example.com'; p.post('/cadastro.php', nome=nome, email=p.email, senha=senha); ok('Meus grupos' in p.html, f'cadastro {nome}'); return p
a, b, c = nova('Ana'), nova('Bia'), nova('Caio')
ok('/login.php' in Pessoa().ir('/').url, 'sem login vai pro login')
a.post('/', acao='criar', nome='Praia <script>alert(1)</script>'); g = a.url.replace(BASE, ''); ok('/grupo.php?id=' in g, 'criou grupo')
ok('<script>' not in a.html, 'nome do grupo escapado')
cod = re.search(r'convidar <strong>(\w{8})', a.html)[1]
ok(b.ir(g).status == 404, 'quem nao e do grupo nao ve')
ok(b.post('/', acao='entrar', codigo='ZZZZZZZZ').html.count('Não achei') == 1, 'codigo errado')
b.post('/', acao='entrar', codigo=cod.lower()); c.post('/', acao='entrar', codigo=cod); ok(b.url.endswith(g) and c.url.endswith(g), 'entraram pelo codigo')
ids = dict((nm, i) for i, nm in re.findall(r'<option value="(\d+)"[^>]*>(\w+)<', a.ir(g).html)); ok(len(ids) == 3, '3 membros')
todos = list(ids.values())
a.post(g, acao='despesa', descricao='Mercado', valor='100,00', pago_por=ids['Ana'], quem=todos)
b.post(g, acao='despesa', descricao='Gasolina', valor='60', pago_por=ids['Bia'], quem=[ids['Bia'], ids['Caio']])
h = c.ir(g).html
ok('Recebe R$ 66,66' in h and 'Deve R$ 3,33' in h and 'Deve R$ 63,33' in h, 'saldos')
ok('Deve R$ 63,33' in c.ir('/').html, 'saldo na lista de grupos')
item = re.search(r'name="item" value="(\d+)"', a.ir(g).html)[1]
ok('Só quem lançou' in c.post(g, acao='apagar_despesa', item=item).html, 'terceiro nao apaga despesa')
ok('Só quem paga' in c.post(g, acao='acerto', de=ids['Bia'], para=ids['Ana'], valor='3,33').html, 'terceiro nao registra acerto')
ok('Valor inválido' in a.post(g, acao='despesa', descricao='x', valor='-5', pago_por=ids['Ana'], quem=todos).html, 'valor negativo')
ok('Escolhe quem' in a.post(g, acao='despesa', descricao='x', valor='5', pago_por=999999, quem=todos).html, 'pagador de fora')
ok('Escolhe quem' in a.post(g, acao='despesa', descricao='x', valor='5', pago_por=ids['Ana']).html, 'sem participante')
ok(a.ir(g, {'csrf': 'x', 'acao': 'despesa'}).status == 403, 'csrf')
b.post(g, acao='acerto', de=ids['Bia'], para=ids['Ana'], valor='3,33'); c.post(g, acao='acerto', de=ids['Caio'], para=ids['Ana'], valor='63,33')
ok('Ninguém deve nada' in c.html and c.html.count('Em dia') == 3, 'tudo quitado')
for p in ('/app/schema.sql', '/../app/bootstrap.php', '/.env', '/docker-compose.yml'): ok(Pessoa().ir(p).status in (400, 403, 404), f'arquivo exposto {p}')
r = Pessoa(); ok('Já existe' in r.post('/cadastro.php', nome='X', email=a.email, senha=senha).html, 'email repetido')
for _ in range(8): r.post('/login.php', email=a.email, senha='errada')
ok('Muitas tentativas' in r.post('/login.php', email=a.email, senha=senha).html, 'limite de tentativas')
ok('Meus grupos' in Pessoa().post('/login.php', email=b.email, senha=senha).html, 'login')

m = re.search(r'name="csrf" value="(\w+)"', a.ir('/').html)[1]; a.ir('/logout.php', {'csrf': m}); ok('/login.php' in a.ir('/').url, 'sair')
print(f'OK: {n} verificacoes')
