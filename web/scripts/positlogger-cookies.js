///////////////////////////////////////////////////////////////////////
// Functions to set/reset/check LastActivity cookie for session expiry
function setCookie() {
  var now = new Date();
  var time = now.getTime();
  time += 86400 * 1000;
  now.setTime(time);
  expires = now.toGMTString();
  document.cookie = "LastActivity=LastActivity; expires=" + expires + "; path=/;"
}

function getCookie() {
  if (document.cookie.indexOf('LastActivity=LastActivity') < 0) {
    window.location.href='#sessionExpired';
  }
}
