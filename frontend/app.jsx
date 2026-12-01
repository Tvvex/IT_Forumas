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
