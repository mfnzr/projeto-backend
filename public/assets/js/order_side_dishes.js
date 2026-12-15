// Adiciona e remove acompanhamentos e observações do pedido com Ajax (sem recarregar a página)

const addButton = document.getElementById("add_side_dish");
const select = document.getElementById("side_dish_select");
const list = document.getElementById("side_dish_list");
const noSideDishes = document.getElementById("no_side_dishes");
const message = document.getElementById("side_dish_message");

async function sendRequest(url, formData) {
  const response = await fetch(url, {
    method: "POST",
    headers: { Accept: "application/json" },
    body: formData,
  });

  const data = await response.json();

  if (!response.ok) {
    message.textContent = data.error;
    return null;
  }

  message.textContent = "";
  return data;
}

async function addSideDish() {
  const formData = new FormData();
  formData.append("side_dish_id", select.value);

  const data = await sendRequest(addButton.dataset.url, formData);
  if (data === null) {
    return;
  }

  const sideDish = data.side_dish;

  const item = document.createElement("li");
  item.id = "side_dish_" + sideDish.id;
  item.className = "list-group-item";

  const header = document.createElement("div");
  header.className = "d-flex justify-content-between align-items-center";
  item.appendChild(header);

  const text = document.createElement("span");
  text.textContent = sideDish.name + " - " + sideDish.price;
  header.appendChild(text);

  const removeButton = document.createElement("button");
  removeButton.type = "button";
  removeButton.className = "btn btn-sm btn-outline-danger remove-side-dish";
  removeButton.dataset.url = addButton.dataset.url + "/" + sideDish.id;
  removeButton.innerHTML = '<i class="bi bi-trash"></i> Remover';
  removeButton.addEventListener("click", removeSideDish);
  header.appendChild(removeButton);

  const textarea = document.createElement("textarea");
  textarea.className = "form-control form-control-sm mt-2 note-input";
  textarea.rows = 2;
  textarea.maxLength = 200;
  textarea.placeholder = "Observação (opcional)";
  textarea.setAttribute("aria-label", "Observação");
  textarea.addEventListener("input", updateCounter);
  item.appendChild(textarea);

  const info = document.createElement("div");
  info.className = "d-flex justify-content-between small text-muted";
  item.appendChild(info);

  const status = document.createElement("span");
  status.className = "note-status";
  info.appendChild(status);

  const counter = document.createElement("span");
  counter.className = "note-counter";
  counter.textContent = "0/200";
  info.appendChild(counter);

  const saveButton = document.createElement("button");
  saveButton.type = "button";
  saveButton.className = "btn btn-sm btn-outline-primary save-note";
  saveButton.dataset.url = removeButton.dataset.url;
  saveButton.textContent = "Adicionar observação";
  saveButton.addEventListener("click", saveNote);
  item.appendChild(saveButton);

  const removeNoteButton = document.createElement("button");
  removeNoteButton.type = "button";
  removeNoteButton.className = "btn btn-sm btn-outline-secondary remove-note d-none ms-1";
  removeNoteButton.dataset.url = removeButton.dataset.url;
  removeNoteButton.textContent = "Remover observação";
  removeNoteButton.addEventListener("click", removeNote);
  item.appendChild(removeNoteButton);

  list.appendChild(item);
  noSideDishes.classList.add("d-none");
}

async function removeSideDish(event) {
  const button = event.currentTarget;

  const formData = new FormData();
  formData.append("_method", "DELETE");

  const data = await sendRequest(button.dataset.url, formData);
  if (data === null) {
    return;
  }

  document.getElementById("side_dish_" + data.side_dish_id).remove();

  if (list.children.length === 0) {
    noSideDishes.classList.remove("d-none");
  }
}

function updateCounter(event) {
  const item = event.currentTarget.closest("li");
  item.querySelector(".note-counter").textContent = event.currentTarget.value.length + "/200";
  item.querySelector(".note-status").textContent = "";
}

async function updateNote(button, note) {
  const formData = new FormData();
  formData.append("_method", "PUT");
  formData.append("note", note);

  const data = await sendRequest(button.dataset.url, formData);
  if (data === null) {
    return;
  }

  const item = document.getElementById("side_dish_" + data.side_dish_id);
  const savedNote = data.note ?? "";

  item.querySelector(".note-input").value = savedNote;
  item.querySelector(".note-counter").textContent = savedNote.length + "/200";
  item.querySelector(".note-status").textContent = savedNote === "" ? "Observação removida." : "Observação salva.";
  item.querySelector(".save-note").textContent = savedNote === "" ? "Adicionar observação" : "Salvar edição";
  item.querySelector(".remove-note").classList.toggle("d-none", savedNote === "");
}

function saveNote(event) {
  const button = event.currentTarget;
  updateNote(button, button.closest("li").querySelector(".note-input").value);
}

function removeNote(event) {
  updateNote(event.currentTarget, "");
}

if (addButton !== null) {
  addButton.addEventListener("click", addSideDish);
}

const removeButtons = document.querySelectorAll(".remove-side-dish");
for (const button of removeButtons) {
  button.addEventListener("click", removeSideDish);
}

for (const textarea of document.querySelectorAll(".note-input")) {
  textarea.addEventListener("input", updateCounter);
}

for (const button of document.querySelectorAll(".save-note")) {
  button.addEventListener("click", saveNote);
}

for (const button of document.querySelectorAll(".remove-note")) {
  button.addEventListener("click", removeNote);
}
