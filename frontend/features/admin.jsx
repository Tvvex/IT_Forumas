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
            {u.isBanned && <span className="tag">Uždrausta rašyti</span>}
            <div className="mut">{u.email}</div>
          </div>
          {u.role !== 'administratorius' && (
            <div className="row">
              <button className="b o s" onClick={() => ask({type: 'role', u})}>Keisti teises</button>
              <button className="b o s" onClick={() => ask({
                type: 'confirm',
                text: u.isBanned
                  ? `Panaikinti vartotojo ${u.name} rašymo blokavimą?`
                  : `Uždrausti vartotojui ${u.name} rašyti naujas temas ir komentarus visame forume?`,
                yes: () => api.setUserWritingBan(u.id, !u.isBanned)
              })}>{u.isBanned ? 'Atblokuoti rašymą' : 'Uždrausti rašyti'}</button>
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
  const [err, setErr] = useState('');
  const run = p => p.then(r => {
    if (r?.error) {
      setErr(r.error);
      return;
    }
    close();
  }, () => setErr('Nepavyko atlikti veiksmo. Bandykite dar kartą.'));
  return (
    <div className="back" onClick={close}>
      <div className="card" onClick={e => e.stopPropagation()} role="dialog" aria-modal="true">
        {m.type === 'confirm' && (
          <>
            <h3>Patvirtinkite</h3>
            <p>{m.text}</p>
            {err && <p className="err">{err}</p>}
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
            {err && <p className="err">{err}</p>}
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
            {err && <p className="err">{err}</p>}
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
