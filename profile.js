var profileForm = document.getElementById("profileForm");

profileForm.addEventListener("submit", function(event) {

    event.preventDefault();

    var name = document.getElementById("name").value;
    var email = document.getElementById("email").value;
    var phone = document.getElementById("phone").value;

    var message = document.getElementById("message");

    message.textContent =
        "Profile information received for " + name +
        ". Email: " + email +
        ". Phone: " + phone +
        ". Your profile is not updated yet.";

});
