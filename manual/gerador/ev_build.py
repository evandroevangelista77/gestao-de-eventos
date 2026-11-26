import sys, os, re, base64
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import helpers
from helpers import NAV
import ev_a, ev_b, ev_c
from assets import CSS, LB

OUT = "/Users/evandroevangelista/Desktop/GLPI/Plugins/NOC/gestao-de-eventos/manual/manual-gestao-de-eventos.html"
body = []
body += ev_a.head()
body += ev_a.tour()
body += ev_a.visao()
body += ev_a.acesso()
body += ev_a.criar()
body += ev_a.acoes()
body += ev_b.etapas()
body += ev_b.abas()
body += ev_c.acompanhar()
body += ev_c.admin()
body += ev_c.avisos()
body += ev_c.apoio()

nav = ['<h2>Gestão de Eventos</h2>']
for kind, id_, title, group in NAV:
    if kind == "sec":
        if group:
            nav.append('<div class="grp">%s</div>' % group)
        nav.append('<a href="#%s">%s</a>' % (id_, title))
    else:
        nav.append('<a class="sub" href="#%s">%s</a>' % (id_, title))

doc = ('<!doctype html>\n<html lang="pt-BR">\n<head>\n<meta charset="utf-8">\n<meta name="viewport" content="width=device-width, initial-scale=1">\n'
       '<title>Manual da Gestão de Eventos</title>\n<style>' + CSS + '</style>\n</head>\n<body>\n'
       '<div class="wrap">\n<nav>' + "\n".join(nav) + '</nav>\n<main>\n' + "\n".join(body) +
       '\n<footer style="margin-top:60px;color:var(--mute);font-size:13px">Manual da Gestão de Eventos · versão 1.3.0 · GPLv3+</footer>\n</main>\n</div>\n<script>' + LB + '</script>\n</body>\n</html>\n')
PR = os.path.dirname(OUT) + "/prints/"
import subprocess, tempfile
def emb(m):
    p = PR + os.path.basename(m.group(1))
    if os.path.exists(p):
        tmp = tempfile.mktemp(suffix=".jpg")
        subprocess.run(["sips", "-s", "format", "jpeg", "-s", "formatOptions", "70", p, "--out", tmp], capture_output=True)
        data = open(tmp, "rb").read() if os.path.exists(tmp) else None
        if data:
            os.remove(tmp)
            return 'src="data:image/jpeg;base64,' + base64.b64encode(data).decode() + '"'
        return 'src="data:image/png;base64,' + base64.b64encode(open(p, "rb").read()).decode() + '"'
    return m.group(0)
doc = re.sub(r'src="(prints/[^"]+\.png)"', emb, doc)
open(OUT, "w", encoding="utf-8").write(doc)
t = re.sub(r'data:image/(png|jpeg);base64,[A-Za-z0-9+/=]+', '', doc)
ids = re.findall(r'id="([^"]+)"', t); hrefs = set(re.findall(r'href="#([^"]+)"', t))
print("figuras:", t.count("<figure"), "bytes:", len(doc.encode()), "dup:", [i for i in set(ids) if ids.count(i) > 1], "broken:", [h for h in hrefs if h not in ids])
