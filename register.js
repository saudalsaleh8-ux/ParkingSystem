
function validateRegisterForm() {

    var name = document.getElementById("name").value.trim();
    var email = document.getElementById("email").value.trim();
    var password = document.getElementById("password").value;
    var phone = document.getElementById("phone").value.trim();
    var securityQuestion = document.getElementById("security_question").value;
    var securityAnswer = document.getElementById("security_answer").value.trim();

    var message = document.getElementById("message");

    if (name === "" || email === "" || password === "" ||
        phone === "" || securityQuestion === "" || securityAnswer === "") {

        message.textContent = "Please fill in all fields.";
        return false;
    }

    if (password.length < 8) {
        message.textContent = "Password must be at least 8 characters.";
        return false;
    }

    if (!/^[0-9]{10}$/.test(phone)) {
        message.textContent = "Phone number must contain exactly 10 digits.";
        return false;
    }

    message.textContent = "";

    return true;
}

