<!DOCTYPE html>
<html lang="lt">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Programavimo forumas</title>
<style>
:root {
  --bg: #262a2f;
  --card: #363b42;
  --ink: #f0f2f4;
  --mut: #c0c5cb;
  --line: #555d66;
  --ac: #747e89;
  --acs: #454c54;
  --on: #ffffff;
}
* { box-sizing: border-box; }
body {
  margin: 0;
  background: var(--bg);
  color: var(--ink);
  font-family: Times, "Times New Roman", Georgia, serif;
  font-size: 16px;
  line-height: 1.4;
  padding-bottom: 48px;
}
h1, h2, h3, .logo {
  font-family: Times, "Times New Roman", Georgia, serif;
  line-height: 1.2;
  margin: 0;
  font-weight: bold;
}
a { color: #c9d2dc; text-decoration: underline; }
a:hover { color: #ffffff; }
button, input, textarea, select {
  font: inherit;
  color: inherit;
  border-radius: 0 !important;
}
header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 12px 20px;
  border-bottom: 2px solid var(--line);
  background: var(--card);
  position: sticky;
  top: 0;
  z-index: 5;
}
.logo {
  font-size: 20px;
  cursor: pointer;
  background: none;
  border: 0;
  font-weight: bold;
  text-decoration: underline;
}
main {
  max-width: 860px;
  margin: 0 auto;
  padding: 24px 16px;
}
.card {
  background: var(--card);
  border: 1px solid var(--line);
  border-radius: 0;
  padding: 16px;
  margin-bottom: 12px;
}
.row {
  display: flex;
  gap: 10px;
  align-items: center;
  flex-wrap: wrap;
}
.sp { justify-content: space-between; }
.mut { color: var(--mut); font-size: 14px; }
.b {
  background: var(--ac);
  color: var(--on);
  border: 1px solid var(--ac);
  border-radius: 0;
  padding: 8px 14px;
  cursor: pointer;
  font-weight: normal;
}
.b:hover { background: #626c77; }
.b.o {
  background: var(--card);
  color: var(--ink);
  border: 1px solid var(--line);
}
.b.o:hover { background: var(--acs); }
.b.d {
  background: var(--card);
  color: var(--ink);
  border: 1px solid var(--line);
  text-decoration: underline;
}
.b.s { padding: 4px 10px; font-size: 14px; }
.b:disabled { opacity: .45; cursor: default; }
button:focus-visible, input:focus-visible, textarea:focus-visible, select:focus-visible, summary:focus-visible {
  outline: 2px solid var(--ac);
  outline-offset: 1px;
}
input, textarea, select {
  width: 100%;
  padding: 8px 10px;
  border: 1px solid var(--line);
  border-radius: 0;
  background: var(--bg);
  margin: 4px 0 12px;
}
label { font-weight: bold; font-size: 14px; }
textarea { min-height: 110px; resize: vertical; }
.tag {
  font-size: 12px;
  padding: 1px 6px;
  border-radius: 0;
  border: 1px solid var(--line);
  font-weight: normal;
}
.moderatorius { color: var(--ink); font-style: italic; }
.administratorius { color: var(--ink); font-weight: bold; }
.vartotojas { color: var(--mut); }
.lock { color: var(--mut); }
.err { color: var(--ink); font-weight: bold; border-left: 3px solid var(--ac); padding-left: 8px; }
.ok { color: var(--ink); font-weight: bold; }
.warn { border-left: 4px solid var(--ac); }
.t {
  display: block;
  width: 100%;
  text-align: left;
  cursor: pointer;
  background: var(--card);
  border: 1px solid var(--line);
  border-radius: 0;
  padding: 14px 16px;
  margin-bottom: 8px;
}
.t:hover { background: var(--acs); }
.t h3 { font-size: 18px; text-decoration: underline; }
.rate button {
  border: 1px solid var(--line);
  background: var(--card);
  border-radius: 0;
  cursor: pointer;
  padding: 2px 8px;
}
.rate button.on {
  background: var(--ac);
  color: var(--on);
  border-color: var(--ac);
}
.rate button:disabled { opacity: .4; cursor: default; }
.img-preview {
  max-width: 100%;
  max-height: 360px;
  border: 1px solid var(--line);
  display: block;
  margin: 8px 0;
}
details.menu { position: relative; }
summary {
  cursor: pointer;
  list-style: none;
  padding: 6px 10px;
  border: 1px solid var(--line);
  border-radius: 0;
}
.pop {
  position: absolute;
  right: 0;
  top: 110%;
  background: var(--card);
  border: 1px solid var(--line);
  border-radius: 0;
  padding: 6px;
  min-width: 210px;
  display: grid;
}
.pop button {
  background: none;
  border: 0;
  text-align: left;
  padding: 8px;
  cursor: pointer;
  border-radius: 0;
}
.pop button:hover { background: var(--acs); text-decoration: underline; }
.back {
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,0.5);
  display: grid;
  place-items: center;
  z-index: 9;
  padding: 16px;
}
.back .card { width: min(440px, 100%); margin: 0; }
.tabs button {
  border: 1px solid transparent;
  background: none;
  padding: 8px 12px;
  cursor: pointer;
  border-bottom: 2px solid transparent;
  border-radius: 0;
}
.tabs .on { border: 1px solid var(--line); font-weight: bold; background: var(--acs); }
.chip {
  display: inline-flex;
  gap: 6px;
  align-items: center;
  background: var(--card);
  border: 1px solid var(--line);
  border-radius: 0;
  padding: 2px 6px;
  margin: 2px;
  font-size: 14px;
}
.chip button { border: 0; background: none; cursor: pointer; color: var(--ink); font-weight: bold; }
footer.proj-info {
  max-width: 860px;
  margin: 32px auto 0;
  padding: 12px 16px;
  border-top: 1px solid var(--line);
  font-size: 13px;
  color: var(--mut);
}
</style>
</head>
<body>
<div id="root"></div>

<script src="https://cdn.jsdelivr.net/npm/react@18.3.1/umd/react.production.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/react-dom@18.3.1/umd/react-dom.production.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@babel/standalone@7.25.6/babel.min.js"></script>

<script type="text/babel">
const {useState, useEffect, useContext, createContext} = React;

/* ============ 1. API LAYER (PHP + MySQL) ============ */
const subs = new Set(), bump = () => subs.forEach(f => f());

async function req(action, opts = {}) {
  const {params, body, formData, notify} = opts;
  let url = 'api.php?action=' + encodeURIComponent(action);
  if (params) {
    const qs = new URLSearchParams(params).toString();
    if (qs) url += '&' + qs;
  }
  const fetchOpts = {};
  if (formData) {
    fetchOpts.method = 'POST';
    fetchOpts.body = formData;
  } else if (body !== undefined) {
    fetchOpts.method = 'POST';
    fetchOpts.headers = {'Content-Type': 'application/json'};
    fetchOpts.body = JSON.stringify(body);
  }
  const res = await fetch(url, fetchOpts);
  const data = await res.json();
  if (notify && !data?.error) bump();
  return data;
}

const api = {
  me: () => req('me'),
  login: (email, pw) => req('login', {body: {email, pw}, notify: true}),
  logout: () => req('logout', {body: {}, notify: true}),
  register: f => req('register', {body: f}),
  categories: () => req('categories'),
  category: (id, q) => req('category', {params: {id, q: q || ''}}),
  topic: id => req('topic', {params: {id}}),
  createTopic: ({cat, title, body, pub, files}) => {
    const fd = new FormData();
    fd.append('cat', cat);
    fd.append('title', title);
    fd.append('body', body);
    fd.append('pub', pub ? '1' : '0');
    for (const file of files) fd.append('files[]', file);
    return req('createTopic', {formData: fd, notify: true});
  },
  addComment: (topic, body, files) => {
    const fd = new FormData();
    fd.append('topic', topic);
    fd.append('body', body);
    for (const file of files) fd.append('files[]', file);
    return req('addComment', {formData: fd, notify: true});
  },
  edit: (kind, id, body) => req('edit', {body: {kind, id, body}, notify: true}),
  remove: (kind, id) => req('remove', {body: {kind, id}, notify: true}),
  rate: (kind, id, v) => req('rate', {body: {kind, id, v}, notify: true}),
  notifications: () => req('notifications'),
  warn: (kind, id, uid, text) => req('warn', {body: {kind, id, uid, text}, notify: true}),
  users: () => req('users'),
  setRole: (uid, role) => req('setRole', {body: {uid, role}, notify: true}),
  setModCats: (uid, cats) => req('setModCats', {body: {uid, cats}, notify: true}),
  saveCategory: c => req('saveCategory', {body: c, notify: true}),
  deleteCategory: id => req('deleteCategory', {body: {id}, notify: true})
};

/* ============ 2. UI COMPONENTS ============ */
const Ctx = createContext(), useC = () => useContext(Ctx);
const fmt = d => new Date(d.replace(' ', 'T')).toLocaleString('lt-LT', {dateStyle: 'medium', timeStyle: 'short'});
const ROLE = {
  vartotojas: 'Vartotojas',
  moderatorius: 'Moderatorius',
  administratorius: 'Administratorius'
};

function useData(fn, deps) {
  const [d, setD] = useState();
  const [v, setV] = useState(0);
  useEffect(() => {
    const f = () => setV(x => x + 1);
    subs.add(f);
    return () => subs.delete(f);
  }, []);
  useEffect(() => {
    let on = 1;
    fn().then(x => on && setD(x));
    return () => { on = 0; };
  }, [v, ...deps]);
  return d;
}

function useForm(init) {
  const [f, setF] = useState(init);
  return [f, k => e => setF({...f, [k]: e.target.type === 'checkbox' ? e.target.checked : e.target.value}), setF];
}

const Badge = ({r}) => r === 'vartotojas' ? null : <span className={'tag ' + r}>[{ROLE[r]}]</span>;
const Empty = ({children}) => <div className="card mut">{children}</div>;
function Attachments({items}) {
  if (!items || !items.length) return null;
  return (
    <div>
      <b>Prisegti failai</b>
      {items.map(a => (
        <div key={a.id} style={{marginTop: 8}}>
          {a.img && <img className="img-preview" src={a.url + '&inline=1'} alt={a.name} />}
          <a href={a.url}>[Atsisiųsti: {a.name}]</a> <span className="mut">({a.size})</span>
        </div>
      ))}
    </div>
  );
}

function Header() {
  const {me, go} = useC();
  return (
    <header>
      <button className="logo" onClick={() => go('home')}>Programavimo forumas</button>
      {me ? (
        <details className="menu">
          <summary>{me.name} ▾</summary>
          <div className="pop" onClick={e => e.currentTarget.parentNode.open = false}>
            <button onClick={() => go('notes')}>Peržiūrėti pranešimus</button>
            {me.role === 'administratorius' && <button onClick={() => go('admin')}>Administravimas</button>}
            <button onClick={() => api.logout().then(() => go('home'))}>Atsijungti</button>
          </div>
        </details>
      ) : (
        <div className="row">
          <button className="b o" onClick={() => go('login')}>Prisijungti</button>
          <button className="b" onClick={() => go('register')}>Prisiregistruoti</button>
        </div>
      )}
    </header>
  );
}

function Home() {
  const {go} = useC();
  const cs = useData(api.categories, []);
  if (!cs) return null;
  return (
    <>
      <h1>Kategorijos</h1>
      <p className="mut">Pasirinkite kategoriją ir peržiūrėkite jos temas.</p>
      {cs.map(c => (
        <button key={c.id} className="t" onClick={() => go('cat', c.id)}>
          <h3>{c.name}</h3>
          <span className="mut">{c.desc} · temų: {c.count}</span>
        </button>
      ))}
    </>
  );
}

function Category({id}) {
  const {me, go} = useC();
  const [q, setQ] = useState('');
  const [qs, setQs] = useState('');
  const d = useData(() => api.category(id, qs), [id, qs]);
  if (!d) return null;
  return (
    <>
      <div className="row sp">
        <h1>{d.cat.name}</h1>
        {me && <button className="b" onClick={() => go('new', id)}>Kurti temą</button>}
      </div>
      <form className="row" onSubmit={e => { e.preventDefault(); setQs(q); }}>
        <input style={{flex: 1, margin: '12px 0'}} placeholder="Raktažodžiai temų pavadinimuose" value={q} onChange={e => setQ(e.target.value)} />
        <button className="b">Ieškoti</button>
      </form>
      {!d.topics.length && <Empty>{qs ? 'Pagal „' + qs + '“ temų nerasta.' : 'Kategorijoje dar nėra temų. Sukurkite pirmąją.'}</Empty>}
      {d.topics.map(t => (
        <button key={t.id} className="t" onClick={() => go('topic', t.id)}>
          <h3>{!t.pub && <span className="lock" title="Tik registruotiems">[Registruotiems] </span>}{t.title}</h3>
          <span className="mut">{t.authorName} · {fmt(t.at)} · įvertinimas {t.score} · komentarų {t.n}</span>
        </button>
      ))}
    </>
  );
}

function Msg({kind, it, onGone}) {
  const {me, ask} = useC();
  const [ed, setEd] = useState(false);
  const [txt, setTxt] = useState(it.body);
  const [err, setErr] = useState('');
  useEffect(() => { setTxt(it.body); }, [it.body]);
  const save = () => api.edit(kind, it.id, txt).then(r => r.error ? setErr(r.error) : (setErr(''), setEd(false)));
  return (
    <div className="card">
      <div className="row sp">
        <div className="row">
          <b>{it.authorName}</b>
          <Badge r={it.authorRole} />
          <span className="mut">{fmt(it.at)}</span>
        </div>
        <div className="rate row">
          <button className={it.mine === 1 ? 'on' : ''} disabled={!me || me.id === it.author} onClick={() => api.rate(kind, it.id, 1)} aria-label="Patinka">+1</button>
          <b>{it.score}</b>
          <button className={it.mine === -1 ? 'on' : ''} disabled={!me || me.id === it.author} onClick={() => api.rate(kind, it.id, -1)} aria-label="Nepatinka">-1</button>
        </div>
      </div>
      {ed ? (
        <>
          <textarea value={txt} onChange={e => setTxt(e.target.value)} />
          <button className="b s" onClick={save}>Baigti redaguoti</button>{' '}
          <button className="b o s" onClick={() => { setEd(false); setErr(''); }}>Atšaukti</button>
        </>
      ) : (
        <p style={{whiteSpace: 'pre-wrap'}}>{it.body}</p>
      )}
      <Attachments items={it.atts} />
      {err && <p className="err">{err}</p>}
      <div className="row">
        {it.canEdit && !ed && <button className="b o s" onClick={() => setEd(true)}>Redaguoti žinutę</button>}
        {it.canDelete && (
          <button className="b d s" onClick={() => ask({type: 'confirm', text: kind === 't' ? 'Ištrinti temą su visais komentarais?' : 'Ištrinti šią žinutę?', yes: () => api.remove(kind, it.id).then(onGone)})}>
            {kind === 't' && it.author !== me.id ? 'Ištrinti temą' : 'Ištrinti žinutę'}
          </button>
        )}
        {it.canWarn && <button className="b o s" onClick={() => ask({type: 'warn', kind, id: it.id, uid: it.author, name: it.authorName})}>Duoti įspėjimą</button>}
      </div>
    </div>
  );
}

function Topic({id}) {
  const {go} = useC();
  const d = useData(() => api.topic(id), [id]);
  const [c, setC] = useState('');
  const [files, setFiles] = useState([]);
  const [fileInputKey, setFileInputKey] = useState(0);
  const [err, setErr] = useState('');
  if (!d) return null;
  if (d.denied) return <Empty>Ši tema skirta registruotiems vartotojams. <a href="#" onClick={e => { e.preventDefault(); go('login'); }}>Prisijunkite</a>, kad ją matytumėte.</Empty>;
  const {t, cat, comments} = d;
  const post = e => {
    e.preventDefault();
    api.addComment(id, c, files).then(r => r.error ? setErr(r.error) : (
      setC(''),
      setFiles([]),
      setFileInputKey(key => key + 1),
      setErr('')
    ));
  };
  return (
    <>
      <p><a href="#" onClick={e => { e.preventDefault(); go('cat', cat.id); }}>← {cat.name}</a></p>
      <h1 style={{marginBottom: 12}}>{!t.pub && '[Registruotiems] '}{t.title}</h1>
      <Msg kind="t" it={t} onGone={() => go('cat', cat.id)} />
      {t.atts === null ? (
        <Empty>Prisegtus failus mato tik prisijungę vartotojai.</Empty>
      ) : t.atts.length > 0 && (
        <div className="card">
          <Attachments items={t.atts} />
        </div>
      )}
      <h2 style={{margin: '20px 0 10px'}}>Komentarai</h2>
      {comments === null ? (
        <Empty>Komentarus mato tik prisijungę vartotojai.</Empty>
      ) : (
        <>
          {!comments.length && <Empty>Komentarų dar nėra.</Empty>}
          {comments.map(x => <Msg key={x.id} kind="c" it={x} onGone={() => {}} />)}
          <form className="card" onSubmit={post}>
            <label>Jūsų komentaras<textarea value={c} onChange={e => setC(e.target.value)} /></label>
            <label>
              Prisegti failus (JPG, PNG, GIF, PDF arba TXT; iki 5 MB kiekvienas)
              <input key={fileInputKey} type="file" multiple accept=".jpg,.jpeg,.png,.gif,.pdf,.txt"
                onChange={e => setFiles([...e.target.files])} />
            </label>
            {err && <p className="err">{err}</p>}
            <button className="b">Rašyti komentarą</button>
          </form>
        </>
      )}
    </>
  );
}

function NewTopic({cat}) {
  const {go} = useC();
  const [f, set] = useForm({title: '', body: '', pub: true, files: []});
  const [err, setErr] = useState('');
  const sub = e => {
    e.preventDefault();
    api.createTopic({cat, title: f.title, body: f.body, pub: f.pub, files: f.files}).then(r => r.error ? setErr(r.error) : go('topic', r.id));
  };
  return (
    <form className="card" onSubmit={sub}>
      <h1 style={{marginBottom: 12}}>Nauja tema</h1>
      <label>Pavadinimas<input value={f.title} onChange={set('title')} /></label>
      <label>Žinutė<textarea value={f.body} onChange={set('body')} /></label>
      <label>Prisegti failus (nebūtina)<input type="file" multiple onChange={e => set('files')({target: {value: [...e.target.files]}})} /></label>
      <label className="row">
        <input type="checkbox" style={{width: 'auto', margin: 0}} checked={!f.pub} onChange={e => set('pub')({target: {value: !e.target.checked}})} /> Tik registruotiems vartotojams
      </label>
      {err && <p className="err">{err}</p>}
      <div className="row" style={{marginTop: 12}}>
        <button className="b">Skelbti</button>
        <button type="button" className="b o" onClick={() => go('cat', cat)}>Atšaukti</button>
      </div>
    </form>
  );
}

function Login({msg}) {
  const {go} = useC();
  const [f, set] = useForm({email: '', pw: ''});
  const [err, setErr] = useState('');
  return (
    <form className="card" onSubmit={e => { e.preventDefault(); api.login(f.email, f.pw).then(r => r.error ? setErr(r.error) : go('home')); }}>
      <h1 style={{marginBottom: 12}}>Prisijungti</h1>
      {msg && <p className="ok">{msg}</p>}
      <label>El. paštas<input type="email" value={f.email} onChange={set('email')} /></label>
      <label>Slaptažodis<input type="password" value={f.pw} onChange={set('pw')} /></label>
      {err && <p className="err">{err}</p>}
      <button className="b">Prisijungti</button>
      <p className="mut">Testinės paskyros: admin@forumas.lt, moderatorius@forumas.lt, vartotojas@forumas.lt (slaptažodis: password).</p>
      <a href="#" onClick={e => { e.preventDefault(); go('register'); }}>Neturite paskyros? Prisiregistruokite</a>
    </form>
  );
}

function Register() {
  const {go} = useC();
  const [f, set] = useForm({name: '', email: '', pw: '', pw2: ''});
  const [err, setErr] = useState('');
  return (
    <form className="card" onSubmit={e => { e.preventDefault(); api.register(f).then(r => r.error ? setErr(r.error) : go('login', null, 'Paskyra sukurta. Dabar prisijunkite.')); }}>
      <h1 style={{marginBottom: 12}}>Prisiregistruoti</h1>
      <label>Vartotojo vardas<input value={f.name} onChange={set('name')} /></label>
      <label>El. paštas<input type="email" value={f.email} onChange={set('email')} /></label>
      <label>Slaptažodis<input type="password" value={f.pw} onChange={set('pw')} /></label>
      <label>Slaptažodžio patvirtinimas<input type="password" value={f.pw2} onChange={set('pw2')} /></label>
      {err && <p className="err">{err}</p>}
      <button className="b">Registruoti</button>
    </form>
  );
}

function Notes() {
  const {go} = useC();
  const ns = useData(api.notifications, []);
  if (!ns) return null;
  return (
    <>
      <h1 style={{marginBottom: 12}}>Pranešimai</h1>
      {!ns.length && <Empty>Pranešimų nėra.</Empty>}
      {ns.map(n => (
        <div key={n.id} className={'card ' + (n.type === 'ispejimas' ? 'warn' : '')}>
          <p style={{margin: '0 0 6px'}}>{n.text}</p>
          <div className="row sp">
            <span className="mut">{fmt(n.at)}</span>
            {n.topic && <button className="b o s" onClick={() => go('topic', n.topic)}>Peržiūrėti atsakymus</button>}
          </div>
        </div>
      ))}
    </>
  );
}

function ModRow({u, cats}) {
  const [sel, setSel] = useState(u.cats || []);
  const [add, setAdd] = useState('');
  const [saved, setSaved] = useState(false);
  const free = cats.filter(c => !sel.includes(c.id));
  return (
    <div className="card">
      <b>{u.name}</b>
      <div>
        {sel.map(id => (
          <span className="chip" key={id}>
            {cats.find(c => c.id === id)?.name}
            <button aria-label="Atimti" onClick={() => { setSel(sel.filter(x => x !== id)); setSaved(false); }}>[x]</button>
          </span>
        ))}
        {!sel.length && <span className="mut"> Kategorijų nėra</span>}
      </div>
      <div className="row" style={{marginTop: 8}}>
        <select style={{width: 'auto', margin: 0}} value={add} onChange={e => setAdd(e.target.value)}>
          <option value="">Pasirinkite kategoriją</option>
          {free.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}
        </select>
        <button className="b o s" disabled={!add} onClick={() => { setSel([...sel, +add]); setAdd(''); setSaved(false); }}>+</button>
        <button className="b s" onClick={() => api.setModCats(u.id, sel).then(() => setSaved(true))}>Patvirtinti</button>
        {saved && <span className="ok">Išsaugota</span>}
      </div>
    </div>
  );
}

function CatForm({c, done}) {
  const [f, set] = useForm(c || {name: '', desc: ''});
  const [err, setErr] = useState('');
  return (
    <form className="card" onSubmit={e => { e.preventDefault(); api.saveCategory(f).then(r => r.error ? setErr(r.error) : (done(), set('name')({target: {value: ''}}), set('desc')({target: {value: ''}}))); }}>
      <label>Pavadinimas<input value={f.name} onChange={set('name')} /></label>
      <label>Aprašymas<input value={f.desc} onChange={set('desc')} /></label>
      {err && <p className="err">{err}</p>}
      <button className="b s">Išsaugoti</button>
    </form>
  );
}

function Admin() {
  const {ask} = useC();
  const [tab, setTab] = useState('mods');
  const [edit, setEdit] = useState(null);
  const us = useData(api.users, []);
  const cs = useData(api.categories, []);
  if (!us || !cs) return null;
  return (
    <>
      <h1 style={{marginBottom: 8}}>Administravimas</h1>
      <div className="tabs row">
        {[['mods', 'Moderatoriai'], ['users', 'Vartotojai'], ['cats', 'Kategorijos']].map(([k, n]) => (
          <button key={k} className={tab === k ? 'on' : ''} onClick={() => setTab(k)}>{n}</button>
        ))}
      </div>
      {tab === 'mods' && us.filter(u => u.role === 'moderatorius').map(u => <ModRow key={u.id + '-' + (u.cats || []).join()} u={u} cats={cs} />)}
      {tab === 'users' && us.map(u => (
        <div className="card row sp" key={u.id}>
          <div>
            <b>{u.name}</b> <Badge r={u.role} />
            <div className="mut">{u.email}</div>
          </div>
          {u.role !== 'administratorius' && (
            <div className="row">
              <button className="b o s" onClick={() => ask({type: 'role', u})}>Keisti teises</button>
            </div>
          )}
        </div>
      ))}
      {tab === 'cats' && (
        <>
          {cs.map(c => edit === c.id ? <CatForm key={c.id} c={c} done={() => setEdit(null)} /> : (
            <div className="card row sp" key={c.id}>
              <div><b>{c.name}</b><div className="mut">{c.desc}</div></div>
              <div className="row">
                <button className="b o s" onClick={() => setEdit(c.id)}>Redaguoti</button>
                <button className="b d s" onClick={() => ask({type: 'confirm', text: 'Ištrinti kategoriją su visomis temomis ir komentarais?', yes: () => api.deleteCategory(c.id)})}>Ištrinti</button>
              </div>
            </div>
          ))}
          <h3 style={{margin: '16px 0 8px'}}>Sukurti kategoriją</h3>
          <CatForm done={() => {}} />
        </>
      )}
    </>
  );
}

function Modal({m, close}) {
  const [txt, setTxt] = useState('');
  const [role, setRole] = useState(m.u && m.u.role);
  const run = p => p.then(close);
  return (
    <div className="back" onClick={close}>
      <div className="card" onClick={e => e.stopPropagation()} role="dialog" aria-modal="true">
        {m.type === 'confirm' && (
          <>
            <h3>Patvirtinkite</h3>
            <p>{m.text}</p>
            <div className="row">
              <button className="b d" onClick={() => run(m.yes())}>Taip</button>
              <button className="b o" onClick={close}>Ne</button>
            </div>
          </>
        )}
        {m.type === 'warn' && (
          <>
            <h3>Įspėjimas: {m.name}</h3>
            <textarea value={txt} onChange={e => setTxt(e.target.value)} placeholder="Įspėjimo žinutė" />
            <div className="row">
              <button className="b" disabled={!txt.trim()} onClick={() => run(api.warn(m.kind, m.id, m.uid, txt))}>Siųsti</button>
              <button className="b o" onClick={close}>Atšaukti</button>
            </div>
          </>
        )}
        {m.type === 'role' && (
          <>
            <h3>Keisti teises: {m.u.name}</h3>
            <select value={role} onChange={e => setRole(e.target.value)}>
              <option value="vartotojas">Vartotojas</option>
              <option value="moderatorius">Moderatorius</option>
            </select>
            <div className="row">
              <button className="b" onClick={() => run(api.setRole(m.u.id, role))}>Patvirtinti</button>
              <button className="b o" onClick={close}>Atšaukti</button>
            </div>
          </>
        )}
      </div>
    </div>
  );
}

function App() {
  const me = useData(api.me, []);
  const [r, setR] = useState({n: 'home'});
  const [modal, ask] = useState(null);

  const go = (n, id, msg) => { setR({n, id, msg}); window.scrollTo(0, 0); };
  if (me === undefined) return null;

  const guard = (ok, el) => ok ? el : <Empty>Šis puslapis nepasiekiamas jūsų rolei.</Empty>;
  const pages = {
    home: <Home />,
    cat: <Category id={r.id} />,
    topic: <Topic id={r.id} />,
    new: guard(me, <NewTopic cat={r.id} />),
    login: <Login msg={r.msg} />,
    register: <Register />,
    notes: guard(me, <Notes />),
    admin: guard(me && me.role === 'administratorius', <Admin />)
  };

  return (
    <Ctx.Provider value={{me, go, ask}}>
      <Header />
      <main>{pages[r.n]}</main>
      <footer className="proj-info">
        IT Projektas „Programavimo forumas“ · Autorius: Markas Raulynaitis (IFF-4/6)
      </footer>
      {modal && <Modal m={modal} close={() => ask(null)} />}
    </Ctx.Provider>
  );
}

ReactDOM.createRoot(document.getElementById('root')).render(<App />);
</script>
</body>
</html>