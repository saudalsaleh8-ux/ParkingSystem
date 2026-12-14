var loginForm = document.getElementById("loginForm");

loginForm.addEventListener("submit", function(event) {

    event.preventDefault();

    var email = document.getElementById("email").value;

    var message = document.getElementById("message");

    message.textContent =
        "Login information received for " + email +
        ". Your login is not verified yet.";

});
