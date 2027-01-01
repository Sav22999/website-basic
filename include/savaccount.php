<?php
/**
 * "Continue with SavAccount": the box of the button, hidden until
 * js/savaccount.js knows that this installation has the sign-in configured.
 */
function savaccount_box($or_text)
{
    echo '<div class="savaccount-box hidden2" id="savaccount-box"><div class="savaccount-slot"></div>'
        . '<p class="savaccount-or"><span>' . te($or_text) . '</span></p></div>';
}
