function Home() {
  const {me, go} = useC();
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
          {me?.role === 'moderatorius' && me.cats.includes(c.id) && (
            <span className="tag moderatorius" style={{marginLeft: 8}}>Jūsų kategorija moderavimui</span>
          )}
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
        {me && !me.isBanned && <button className="b" onClick={() => go('new', id)}>Kurti temą</button>}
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
          {it.authorBanned && <span className="tag">Uždrausta rašyti</span>}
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
        {it.canBan && <button className="b o s" onClick={() => ask({
          type: 'confirm',
          text: it.authorBanned
            ? `Panaikinti vartotojo ${it.authorName} rašymo blokavimą?`
            : `Uždrausti vartotojui ${it.authorName} rašyti naujas temas ir komentarus visame forume?`,
          yes: () => api.setWritingBan(kind, it.id, it.author, !it.authorBanned)
        })}>{it.authorBanned ? 'Atblokuoti rašymą' : 'Uždrausti rašyti'}</button>}
        {it.canWarn && <button className="b o s" onClick={() => ask({type: 'warn', kind, id: it.id, uid: it.author, name: it.authorName})}>Duoti įspėjimą</button>}
      </div>
    </div>
  );
}

function Topic({id}) {
  const {me, go} = useC();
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
      {comments ? (
        me?.isBanned ? (
          <>
            {comments.map(x => <Msg key={x.id} kind="c" it={x} onGone={() => {}} />)}
            <Empty>Jums uždrausta rašyti naujus komentarus ir temas.</Empty>
          </>
        ) : <>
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
      ) : (
        <Empty>Komentarus mato tik prisijungę vartotojai.</Empty>
      )}
    </>
  );
}

function NewTopic({cat}) {
  const {me, go} = useC();
  const [f, set] = useForm({title: '', body: '', pub: true, files: []});
  const [err, setErr] = useState('');
  const sub = e => {
    e.preventDefault();
    api.createTopic({cat, title: f.title, body: f.body, pub: f.pub, files: f.files}).then(r => r.error ? setErr(r.error) : go('topic', r.id));
  };
  if (me?.isBanned) {
    return (
      <>
        <h1>Nauja tema</h1>
        <Empty>Jums uždrausta rašyti naujas temas ir komentarus.</Empty>
        <button className="b o" style={{marginTop: 12}} onClick={() => go('cat', cat)}>Atgal į kategoriją</button>
      </>
    );
  }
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
