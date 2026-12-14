
function validateCancelForm() {

    var bookingID = document.getElementById("bookingID").value;
    var email = document.getElementById("email").value.trim();

    var message = document.getElementById("message");

    // Check empty fields
    if (bookingID === "" || email === "") {
        message.textContent = "Please fill in all fields.";
        return false;
    }

    // Check booking ID
    if (Number(bookingID) <= 0 || !Number.isInteger(Number(bookingID))) {
        message.textContent = "Please enter a valid Booking ID.";
        return false;
    }

    // Check email
    var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    if (!emailPattern.test(email)) {
        message.textContent = "Please enter a valid email address.";
        return false;
    }

    // All checks passed
    message.textContent = "";

    return true;
}

