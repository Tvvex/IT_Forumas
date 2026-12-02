const {useState, useEffect, useContext, createContext} = React;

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
  setWritingBan: (kind, id, uid, banned) => req('setWritingBan', {body: {kind, id, uid, banned}, notify: true}),
  users: () => req('users'),
  setRole: (uid, role) => req('setRole', {body: {uid, role}, notify: true}),
  setUserWritingBan: (uid, banned) => req('setUserWritingBan', {body: {uid, banned}, notify: true}),
  setModCats: (uid, cats) => req('setModCats', {body: {uid, cats}, notify: true}),
  saveCategory: c => req('saveCategory', {body: c, notify: true}),
  deleteCategory: id => req('deleteCategory', {body: {id}, notify: true})
};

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
