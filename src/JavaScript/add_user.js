// Add User form: shows the fields that belong to the chosen user type.
const userType = document.getElementById("user_type");

function showFields() {
  document.querySelectorAll("[data-for]").forEach((group) => {
    const used = group.dataset.for.split(" ").includes(userType.value);
    group.hidden = !used;
    group.querySelector("select").disabled = !used;
  });
}

userType.addEventListener("change", showFields);
showFields();
