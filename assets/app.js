// The page logic. The comparison itself runs in PHP, in api/compare.php.
import { createTree } from "./tree.bundle.js";

const $ = (id) => document.getElementById(id);
const { text, examples, lang: first } = JSON.parse($("data").textContent);
let lang = first, result = null, tree = null, shown = 0, timer = 0, latest = 0;
const t = (key, values = {}) => text[lang][key].replace(/\{(\w+)\}/g, (_, k) => values[k]);

const element = (tag, name, content) => {   // content is always text, never HTML
  const e = document.createElement(tag);
  if (name) e.className = name;
  if (content !== undefined) e.textContent = content;
  return e;
};

function showError(id, message) {
  $(`${id}-error`).textContent = message;
  $(`${id}-error`).hidden = !message;
  if (id !== "form") $(id).setAttribute("aria-invalid", String(Boolean(message)));
}

const request = (format = "") => fetch(`api/compare.php${format}`, {
  method: "POST",
  headers: { "Content-Type": "application/json" },
  body: JSON.stringify({ old_text: $("old").value, new_text: $("new").value, lang }),
});

async function compare(play = true) {
  const mine = ++latest;
  $("compare").disabled = true;
  try {
    const response = await request(), answer = await response.json();
    if (mine !== latest) return;   // a newer request is on its way
    ["old", "new", "form"].forEach((id) => showError(id, ""));
    if (!response.ok) {
      showError(answer.side ?? "form", answer.error);
      return;
    }
    result = answer;
    render(play);
  } catch {
    if (mine === latest) showError("form", t("error.network"));
  } finally {
    if (mine === latest) $("compare").disabled = false;
  }
}

function render(play) {
  const { summary, changes } = result;
  const level = summary.breaks ? "breaks" : summary.check ? "check" : "safe";
  $("result").hidden = $("changes").hidden = false;
  $("verdict").textContent = result.verdict;
  $("verdict").className = `verdict ${level}`;
  $("counts").replaceChildren(...["breaks", "check", "safe"].map((key) => {
    const li = element("li");
    li.append(element("b", "", summary[key]), t(`level.${key}`));
    return li;
  }));
  $("none").hidden = changes.length > 0;
  $("list").replaceChildren(...changes.map((c) => {
    const li = element("li"), card = element("button"), head = element("span", "head");
    card.type = "button";
    card.dataset.path = c.path;
    card.setAttribute("aria-pressed", "false");
    head.append(element("span", "path", c.path), element("span", `level ${c.level}`, t(`level.${c.level}`)));
    card.append(head, element("span", "values", [c.old, c.new].filter(Boolean).join(" \u2192 ")), element("span", "", c.message));
    if (c.advice) card.append(element("span", "advice", c.advice));
    card.onclick = () => select(c.path, true);
    li.append(card);
    return li;
  }));
  if (play) drawTree();
  describeTree();
}

function describeTree() {
  $("cut").hidden = !tree || shown >= result.summary.fields;
  $("cut").textContent = t("page.cut", { shown, all: result.summary.fields });
  if (!tree) $("stage").textContent = t("page.no3d");
}

function drawTree() {
  try {
    tree ??= createTree($("stage"), { tip: $("tip"), onPick: (path) => select(path, false) });
    shown = tree.show(result.tree);
    playSlide();
  } catch (error) {
    console.error(error);
    tree = null;
    $("stage").classList.add("flat");
    document.querySelector(".slide").hidden = true;
  }
}

function playSlide() {
  cancelAnimationFrame(timer);
  const set = (p) => { $("slide").value = p * 1000; tree.progress(p); };
  if (matchMedia("(prefers-reduced-motion: reduce)").matches) return set(1);
  const start = performance.now() + 700;
  const step = (now) => {
    const p = Math.min(1, Math.max(0, (now - start) / 2600));
    set(p);
    if (p < 1) timer = requestAnimationFrame(step); else document.body.dataset.ready = "1";
  };
  delete document.body.dataset.ready;
  set(0);
  timer = requestAnimationFrame(step);
}

function select(path, fromList) {
  for (const card of $("list").querySelectorAll("button")) {
    const on = card.dataset.path === path;
    card.setAttribute("aria-pressed", String(on));
    if (on && !fromList) card.scrollIntoView({ block: "nearest", behavior: "smooth" });
  }
  tree?.highlight(path);
  if (fromList) $("stage").scrollIntoView({ block: "nearest", behavior: "smooth" });
}

function setLanguage(next) {
  lang = next;
  document.documentElement.lang = lang;
  document.querySelectorAll("[data-t]").forEach((e) => { e.textContent = t(e.dataset.t); });
  document.querySelectorAll("[data-lang]").forEach((b) => b.setAttribute("aria-pressed", String(b.dataset.lang === lang)));
  $("slide").setAttribute("aria-label", t("page.slide"));
  $("stage").setAttribute("aria-label", t("page.tree"));
  history.replaceState(null, "", lang === "en" ? location.pathname : `?lang=${lang}`);
  compare(false);   // the messages come from the server in the new language
}

$("form").onsubmit = (event) => { event.preventDefault(); compare(); };
$("example").onchange = () => {
  const { old, new: next } = examples[$("example").value];
  $("old").value = old;
  $("new").value = next;
  compare();
};
$("slide").oninput = () => { cancelAnimationFrame(timer); document.body.dataset.ready = "1"; tree?.progress($("slide").value / 1000); };
document.querySelectorAll("[data-lang]").forEach((b) => { b.onclick = () => setLanguage(b.dataset.lang); });
$("report").onclick = async () => {
  try {
    const response = await request("?format=markdown");
    if (!response.ok) return compare(false);   // shows what is wrong with the text
    const link = element("a");
    link.href = URL.createObjectURL(await response.blob());
    link.download = "api-change-report.md";
    link.click();
    setTimeout(() => URL.revokeObjectURL(link.href), 1000);
  } catch {
    showError("form", t("error.network"));
  }
};

// The labels on the tiles are drawn once, so the fonts must be ready first
Promise.all(["500 44px Outfit", "500 44px Tamil"].map((f) => document.fonts.load(f, "a\u0b85").catch(() => {}))).then(() => compare());
