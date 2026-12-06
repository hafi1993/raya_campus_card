
<!DOCTYPE html>
<html>
<head>
    <title>Camera Test</title>
</head>
<body>
    <h2>Samsung Phone Camera Test</h2>

    <video id="video" width="320" autoplay playsinline></video>
    <br><br>

    <button onclick="startCamera()">Start Camera</button>

    <p id="message"></p>

    <script>
    async function startCamera() {
        const message = document.getElementById("message");
        const video = document.getElementById("video");

        try {
            const devices = await navigator.mediaDevices.enumerateDevices();

            const cameras = devices.filter(
                device => device.kind === "videoinput"
            );

            message.innerHTML =
                "Cameras found: " + cameras.length;

            const stream = await navigator.mediaDevices.getUserMedia({
                video: true,
                audio: false
            });

            video.srcObject = stream;
            message.innerHTML += "<br>Camera opened successfully!";
        } catch (error) {
            message.innerHTML =
                "Error: " + error.name + "<br>" + error.message;
        }
    }
    </script>
</body>
</html>
