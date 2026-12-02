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
      <p className="mut">Testinės paskyros: admin@forumas.lt, moderatorius@forumas.lt, vartotojas@forumas.lt (slaptažodis: Testas123!).</p>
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
