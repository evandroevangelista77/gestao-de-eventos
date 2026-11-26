import html

FIGS = []
NAV = []


def esc(s):
    return html.escape(s, quote=True)


import os as _os, glob as _glob
SHOWN = [0]
PR_DIR = "/Users/evandroevangelista/Desktop/GLPI/Plugins/NOC/gestao-de-eventos/manual/prints/"


def _figure(fname, caption):
    SHOWN[0] += 1
    n = SHOWN[0]
    return ('<figure data-fig="%02d"><img src="%s" alt="%s"><figcaption><b class="n">Figura %d</b> %s</figcaption></figure>') % (n, "prints/" + fname, esc(caption), n, caption)


def fig(slug, caption, how=""):
    FIGS.append((0, slug, caption, how))
    m = sorted(_glob.glob(PR_DIR + "[0-9][0-9]-" + slug + ".png"))
    if not m:
        return ""
    return _figure(_os.path.basename(m[0]), caption)


def shot(fname, caption):
    if not _os.path.exists(PR_DIR + fname):
        return ""
    return _figure(fname, caption)


def sec(id_, num, title, group=None):
    NAV.append(("sec", id_, "%s. %s" % (num, title), group))
    return '<h2 class="sec" id="%s">%s. %s</h2>' % (id_, num, title)


def sub(id_, title):
    NAV.append(("sub", id_, title, None))
    return '<h3 id="%s">%s</h3>' % (id_, title)


def steps(items):
    return '<ol class="steps">' + "".join("<li><div>%s</div></li>" % i for i in items) + "</ol>"


def table(head, rows, first_bold=True):
    h = "<tr>" + "".join("<th>%s</th>" % c for c in head) + "</tr>"
    b = ""
    for r in rows:
        b += "<tr>" + "".join(('<td class="campo">%s</td>' if (i == 0 and first_bold) else "<td>%s</td>") % c for i, c in enumerate(r)) + "</tr>"
    return "<table>" + h + b + "</table>"


def note(t):
    return '<div class="note">%s</div>' % t


def warn(t):
    return '<div class="warn">%s</div>' % t


def bad(t):
    return '<div class="bad">%s</div>' % t


def ul(items):
    return "<ul>" + "".join("<li>%s</li>" % i for i in items) + "</ul>"


HOW_EX = ""
SHOT = " Para copiar a tela para a área de transferência use Cmd+Ctrl+Shift+4 no Mac; depois clique na figura aqui e cole com Cmd+V."


