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
