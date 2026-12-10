const form = document.querySelector(".contact-form");

if (form) {
  const status = document.querySelector("#form-status");
  const button = form.querySelector('button[type="submit"]');

  form.addEventListener("submit", async (event) => {
    event.preventDefault();

    button.disabled = true;
    status.textContent = "Lähetetään viestiä...";
    status.style.color = "#5d6b74";

    try {
      const response = await fetch(form.action, {
        method: "POST",
        body: new FormData(form)
      });

      const result = await response.json();

      if (response.ok && result.success === true) {
        status.textContent =
          "Kiitos yhteydenotostasi! Viestisi on lähetetty.";
        status.style.color = "#287a45";
        form.reset();
      } else {
        status.textContent =
          result.message || "Viestin lähettäminen epäonnistui.";
        status.style.color = "#b42318";
      }
    } catch (error) {
      status.textContent =
        "Viestin lähettäminen epäonnistui. Yritä myöhemmin uudelleen.";
      status.style.color = "#b42318";
    } finally {
      button.disabled = false;
    }
  });
}

const back = document.querySelector(".back");

if (back) {
  back.addEventListener("click", (event) => {
    if (document.referrer &&
        new URL(document.referrer).origin === location.origin) {
      event.preventDefault();
      history.back();
    }
  });
}