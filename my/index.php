<?php
// The account has no page of its own: who is already signed in goes on from there.
header("Location: /my/login/", true, 302);
exit;
