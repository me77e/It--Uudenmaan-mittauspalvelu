const form = document.querySelector(".contact-form");
if (form) {
  form.addEventListener("submit", (event) => {
    event.preventDefault();
    const data = new FormData(form);
    const subject = "Yhteydenotto verkkosivuilta";
    const body = [
      `Nimi: ${data.get("name")}`,
      `Yritys: ${data.get("company")}`,
      `Sähköposti: ${data.get("email")}`,
      `Puhelin: ${data.get("phone")}`,
      "",
      data.get("message")
    ].join("\r\n");
    location.href = `mailto:toni.sepperi@iumittaus.fi?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(body)}`;
  });
}
const back = document.querySelector(".back");
if (back) {
  back.addEventListener("click", (event) => {
    if (document.referrer && new URL(document.referrer).origin === location.origin) {
      event.preventDefault();
      history.back();
    }
  });
}
