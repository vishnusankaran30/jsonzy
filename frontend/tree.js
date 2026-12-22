// Source of ../assets/tree.bundle.js. Draws the JSON as a tree of ceramic tiles on a table.
// Everything is a function of one number: 0 is the old response and 1 is the new one.
import * as THREE from "three";
import { OrbitControls } from "three/examples/jsm/controls/OrbitControls.js";
import { RoomEnvironment } from "three/examples/jsm/environments/RoomEnvironment.js";
import { RoundedBoxGeometry } from "three/examples/jsm/geometries/RoundedBoxGeometry.js";

const LIMIT = 24, W = 4.6, D = 0.68, H = 0.34, ROW = 0.86, INDENT = 1.05, PX = 130;
const PAINT = { same: "#f5f2ff", group: "#4b4680", removed: "#b3261e", type: "#e3a21a", check: "#7cb7ff", added: "#2f9a63" };
const LIGHT_TEXT = new Set(["group", "removed", "added"]);
const ease = (k) => k * k * (3 - 2 * k);
const part = (p, a, b) => Math.min(1, Math.max(0, (p - a) / (b - a)));

const look = (n) => n.change === "removed" ? "removed" : n.change === "type" ? "type" : n.level === "check" ? "check"
  : n.change === "added" ? "added" : n.children.length ? "group" : "same";

/** Keep changed fields and their parents first when the tree is too large to draw. */
function choose(root) {
  const all = [], changed = new Set();
  (function walk(node, depth, parent) {
    const item = { node, depth, parent, order: all.length };
    all.push(item);
    if (node.level !== "same") for (let i = item; i; i = i.parent) changed.add(i);
    node.children.forEach((c) => walk(c, depth + 1, item));
  })(root, 0, null);
  const keep = new Set();
  for (const item of [...all.filter((i) => changed.has(i)), ...all.filter((i) => !changed.has(i))]) {
    const need = [];
    for (let i = item; i && !keep.has(i); i = i.parent) need.push(i);
    if (keep.size + need.length <= LIMIT) need.forEach((i) => keep.add(i));
  }
  return { total: all.length, items: all.filter((i) => keep.has(i)) };
}

export function createTree(stage, { tip, onPick }) {
  const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
  renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
  renderer.toneMapping = THREE.ACESFilmicToneMapping; renderer.toneMappingExposure = 1.05;
  renderer.shadowMap.enabled = true; renderer.shadowMap.type = THREE.VSMShadowMap;
  stage.replaceChildren(renderer.domElement);
  const scene = new THREE.Scene();
  scene.environment = new THREE.PMREMGenerator(renderer).fromScene(new RoomEnvironment(), 0.03).texture;
  scene.environmentIntensity = 0.36;
  const key = new THREE.DirectionalLight("#fff0da", 3.1);
  key.castShadow = true; key.shadow.mapSize.set(4096, 4096); key.shadow.radius = 5; key.shadow.normalBias = 0.03;
  scene.add(key, key.target);
  const floor = new THREE.Mesh(new THREE.PlaneGeometry(200, 200), new THREE.ShadowMaterial({ opacity: 0.55 }));
  floor.rotation.x = -Math.PI / 2; floor.receiveShadow = true; scene.add(floor);

  const ceramic = (color) => new THREE.MeshPhysicalMaterial({ color, roughness: 0.42, clearcoat: 0.5, clearcoatRoughness: 0.22 });
  const mats = Object.fromEntries(Object.entries(PAINT).map(([k, c]) => [k, ceramic(c)]));
  const pick = ceramic("#ffe066");
  const rodMat = new THREE.MeshStandardMaterial({ color: "#8d86c9", metalness: 0.3, roughness: 0.45 });
  const box = new RoundedBoxGeometry(W, H, D, 4, 0.08), plane = new THREE.PlaneGeometry(W, D), rod = new THREE.BoxGeometry(1, 1, 1);

  const label = (name, value, light) => {
    const cv = document.createElement("canvas"); cv.width = W * PX; cv.height = Math.round(D * PX);
    const g = cv.getContext("2d"); g.textBaseline = "middle"; g.fillStyle = light ? "#fff" : "#1b1a2b";
    const write = (text, weight, x, room, align) => {
      g.font = `${weight} 37px Outfit,Tamil,"Segoe UI",Roboto,Helvetica,Arial,sans-serif`; g.textAlign = align;
      let s = [...text];
      while (s.length > 1 && g.measureText(s.join("")).width > room) s = s.slice(0, -1);
      s = s.length < [...text].length ? s.slice(0, -1).join("") + "\u2026" : text;
      g.fillText(s, x, cv.height / 2 + 2); return g.measureText(s).width;
    };
    const used = write(name, 600, 24, cv.width * 0.6, "left");
    if (value) write(value, 400, cv.width - 24, cv.width - used - 80, "right");
    const map = new THREE.CanvasTexture(cv); map.colorSpace = THREE.SRGBColorSpace; map.anisotropy = renderer.capabilities.getMaxAnisotropy();
    return new THREE.MeshBasicMaterial({ map, transparent: true, toneMapped: false, depthWrite: false, polygonOffset: true, polygonOffsetFactor: -2 });
  };

  const camera = new THREE.PerspectiveCamera(26, 1, 0.1, 500);
  const controls = new OrbitControls(camera, renderer.domElement);
  controls.enableZoom = controls.enablePan = false; controls.rotateSpeed = 0.5;   // the page must still scroll
  controls.minPolarAngle = 0.25; controls.maxPolarAngle = 1.15; controls.minAzimuthAngle = -0.6; controls.maxAzimuthAngle = 0.6;
  renderer.domElement.style.touchAction = "pan-y";
  let view = new THREE.Vector3(-0.14, 1, 0.6).normalize(), tiles = [], group = new THREE.Group(), size = { x: W, z: 4 }, at = 0, chosen = null;
  scene.add(group);
  const draw = () => renderer.render(scene, camera);

  function fit() {
    const w = stage.clientWidth, h = stage.clientHeight; if (!w || !h) return;
    renderer.setSize(w, h); camera.aspect = w / h; camera.updateProjectionMatrix();
    const p = new THREE.Vector3(), target = new THREE.Vector3(); let best = Infinity;
    for (let f = 0.25; f <= 0.75; f += 0.025) {   // the near end looks larger, so the best center is not the middle
      const t = new THREE.Vector3(size.x / 2, 0, size.z * f);
      for (let d = 11; d < Math.min(best, 200); d *= 1.02) {
        camera.position.copy(view).multiplyScalar(d).add(t); camera.lookAt(t); camera.updateMatrixWorld();
        if ([0, size.x].every((x) => [-ROW * 0.6, size.z - ROW * 0.4].every((z) => { p.set(x, 0.2, z).project(camera); return Math.abs(p.x) < 0.95 && Math.abs(p.y) < 0.95; }))) { best = d; target.copy(t); break; }
      }
    }
    controls.target.copy(target); camera.position.copy(view).multiplyScalar(best).add(target);
    key.target.position.copy(target); key.position.copy(target).add(new THREE.Vector3(-9, 15, -4));
    const s = Math.max(size.x, size.z) * 0.75 + 2;
    Object.assign(key.shadow.camera, { left: -s, right: s, top: s, bottom: -s, near: 0.1, far: 70 }); key.shadow.camera.updateProjectionMatrix();
    controls.update(); draw();
  }

  function show(root) {
    group.traverse((o) => { if (o.userData.own) { o.material.map.dispose(); o.material.dispose(); } });
    scene.remove(group); group = new THREE.Group(); scene.add(group); chosen = null;
    const { items } = choose(root);
    const row = new Map(items.map((item, i) => [item, i]));
    tiles = items.map((item, i) => {
      const { node, depth } = item, kind = look(node), start = node.change === "added" ? kind : node.children.length ? "group" : "same";
      const holder = new THREE.Group(), body = new THREE.Mesh(box, mats[start]);
      holder.position.set(depth * INDENT + W / 2, H / 2, i * ROW);
      body.castShadow = body.receiveShadow = true; body.userData.node = node; holder.add(body);
      const face = (name, value, light, under) => {
        const m = new THREE.Mesh(plane, label(name, value, light)); m.userData.own = true;
        m.rotation.x = under ? Math.PI / 2 : -Math.PI / 2; m.position.y = (under ? -1 : 1) * (H / 2 + 0.003); holder.add(m); return m;
      };
      const name = node.name, flips = !["same", "removed", "added", "unknown"].includes(node.change);
      const top = face(name, node.change === "added" ? node.new : node.old, LIGHT_TEXT.has(start));
      // A changed tile turns over. The other side has the new value.
      const under = flips ? face(name, node.new, LIGHT_TEXT.has(kind), true) : null;
      const red = node.change === "removed" ? face(name, node.old, true) : null;
      if (red) red.visible = false;
      group.add(holder);

      const rods = [];
      if (item.parent) {
        const x = (depth - 1) * INDENT + 0.42, up = (i - row.get(item.parent)) * ROW;
        for (const [w, d, px, pz] of [[0.1, up, x, i * ROW - up / 2], [INDENT - 0.42, 0.1, x + (INDENT - 0.42) / 2, i * ROW]]) {
          const r = new THREE.Mesh(rod, rodMat); r.scale.set(w, 0.1, d); r.position.set(px, 0.08, pz);
          r.castShadow = r.receiveShadow = true; group.add(r); rods.push(r);
        }
        rods[0].userData.full = { z: up, x: 0.1 }; rods[1].userData.full = { x: INDENT - 0.42, left: x };
      }
      return { node, kind, start, holder, body, top, under, red, rods, x: holder.position.x, z: holder.position.z, i };
    });
    const changed = tiles.filter((t) => t.kind !== t.start || ["added", "value", "filled"].includes(t.node.change));
    changed.forEach((t, i) => { t.from = changed.length > 1 ? 0.62 * i / (changed.length - 1) : 0.3; });
    const deepest = Math.max(...items.map((i) => i.depth));
    size = { x: deepest * INDENT + W + (tiles.some((t) => t.red) ? 1 : 0), z: items.length * ROW };
    fit(); progress(0);
    return items.length;
  }

  function progress(p) {
    at = p;
    for (const t of tiles) {
      const { holder, body, node } = t;
      const k = t.from === undefined ? 0 : part(p, t.from, t.from + 0.38);
      let paint = t.start;
      holder.position.set(t.x, H / 2, t.z); holder.rotation.set(0, 0, 0); holder.scale.setScalar(1); holder.visible = true;
      if (t.red) {   // the branch breaks, and the tile falls to the side
        if (k > 0.15) paint = "removed";
        t.red.visible = k > 0.15; t.top.visible = !t.red.visible;
        const f = ease(part(k, 0.3, 1));
        holder.position.x += f * 0.95; holder.position.y += Math.sin(f * Math.PI) * 0.8; holder.rotation.y = -f * 0.11;
        t.rods.slice(1).forEach((r) => { const left = 1 - part(k, 0.15, 0.45) * 0.6; r.scale.x = r.userData.full.x * left; r.position.x = r.userData.full.left + r.scale.x / 2; });
      } else if (node.change === "added") {   // a new branch grows
        const grow = ease(k); holder.visible = grow > 0.01; holder.scale.setScalar(Math.max(grow, 0.01));
        holder.position.x -= (1 - grow) * W / 2;
        t.rods.forEach((r) => { r.visible = grow > 0.01; });
      } else if (t.under) {
        const f = ease(k); holder.rotation.x = f * Math.PI; holder.position.y += Math.sin(f * Math.PI) * 0.75;
        if (f > 0.5) paint = t.kind;
      } else if (k > 0.5) paint = t.kind;
      body.material = node.path === chosen ? pick : mats[paint];
      if (node.path === chosen) holder.position.y += 0.25;
    }
    draw();
  }

  const ray = new THREE.Raycaster(), mouse = new THREE.Vector2(); let down = null;
  const hit = (e) => {
    const r = renderer.domElement.getBoundingClientRect();
    mouse.set(((e.clientX - r.left) / r.width) * 2 - 1, 1 - ((e.clientY - r.top) / r.height) * 2); ray.setFromCamera(mouse, camera);
    return ray.intersectObjects(tiles.filter((t) => t.holder.visible).map((t) => t.body))[0]?.object.userData.node;
  };
  renderer.domElement.addEventListener("pointerdown", (e) => { down = [e.clientX, e.clientY]; });
  renderer.domElement.addEventListener("pointerup", (e) => {
    if (!down || Math.hypot(e.clientX - down[0], e.clientY - down[1]) > 6) return;
    const node = hit(e); if (node) onPick(node.path);
  });
  renderer.domElement.addEventListener("pointermove", (e) => {
    const node = e.buttons ? null : hit(e); tip.hidden = !node; if (!node) return;
    tip.textContent = `${node.path}  ${[node.old, node.new].filter(Boolean).filter((v, i, a) => a.indexOf(v) === i).join(" \u2192 ")}`;
    tip.style.left = `${Math.max(8, Math.min(e.clientX + 14, innerWidth - tip.offsetWidth - 8))}px`; tip.style.top = `${Math.max(8, e.clientY - 42)}px`;
  });
  renderer.domElement.addEventListener("pointerleave", () => { tip.hidden = true; });
  controls.addEventListener("change", draw);
  controls.addEventListener("end", () => { view = camera.position.clone().sub(controls.target).normalize(); });
  new ResizeObserver(() => { if (tiles.length) { fit(); progress(at); } }).observe(stage);
  return { show, progress, highlight: (path) => { chosen = path; progress(at); },
    screen: (path) => { const t = tiles.find((x) => x.node.path === path), p = t.holder.position.clone(); p.y += H / 2; p.project(camera); const r = renderer.domElement.getBoundingClientRect(); return [r.left + (p.x + 1) / 2 * r.width, r.top + (1 - p.y) / 2 * r.height]; } };
}
