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
