<?php
function unscrypted_emit_mac_registration(string $apiBase, string $deadline = '', string $supportWhatsApp = '', string $supportEmail = ''): void
{
    $registerUrl = rtrim($apiBase, '/') . '/register.php';
    $verifyUrl = rtrim($apiBase, '/') . '/verify.php';
    echo 'SITE_BASE=' . escapeshellarg(rtrim($apiBase, '/')) . "\n";
    echo 'REGISTER_URL=' . escapeshellarg($registerUrl) . "\n";
    echo 'VERIFY_URL=' . escapeshellarg($verifyUrl) . "\n";
    echo 'DEADLINE=' . escapeshellarg($deadline) . "\n";
    echo 'SUPPORT_WHATSAPP=' . escapeshellarg($supportWhatsApp) . "\n";
    echo 'SUPPORT_EMAIL=' . escapeshellarg($supportEmail) . "\n\n";
    echo <<<'BASH'
gap_trim() {
  printf '%s' "$1" | tr -d '\r' | sed -e 's/^[[:space:]]*//' -e 's/[[:space:]]*$//'
}
gap_prompt() {
  local label="$1"
  local var="$2"
  while true; do
    read -r -p "$label: " val < /dev/tty || true
    val=$(gap_trim "$val")
    if [ -n "$val" ]; then
      printf -v "$var" '%s' "$val"
      return 0
    fi
    echo "[!] Required."
  done
}
gap_json_escape() {
  printf '%s' "$1" | sed 's/\\/\\\\/g; s/"/\\"/g'
}
gap_validate_email() {
  local raw="$1"
  local e
  e=$(gap_trim "$raw")
  if echo "$e" | grep -qE '^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$'; then
    echo "$e"
    return 0
  fi
  echo "[!] Invalid email format. Example: name@example.com" >&2
  return 1
}
gap_validate_name() {
  local raw="$1"
  local n
  n=$(gap_trim "$raw")
  if [ ${#n} -lt 2 ]; then echo "[!] Name is too short." >&2; return 1; fi
  if [ ${#n} -gt 100 ]; then echo "[!] Name is too long." >&2; return 1; fi
  if ! echo "$n" | grep -q ' '; then echo "[!] Please provide First and Last name." >&2; return 1; fi
  if echo "$n" | grep -qE '[0-9]'; then echo "[!] Name cannot contain numbers." >&2; return 1; fi
  if echo "$n" | grep -qE '[^a-zA-Z '"'"' \-\.]'; then echo "[!] Name can only contain letters, spaces, hyphens, and apostrophes." >&2; return 1; fi
  for part in $n; do
    if [ ${#part} -lt 2 ]; then echo "[!] Each name part must be at least 2 characters." >&2; return 1; fi
  done
  echo "$n"
  return 0
}
gap_validate_institute() {
  local raw="$1"
  local v
  v=$(gap_trim "$raw")
  if [ ${#v} -lt 2 ]; then echo "[!] Too short." >&2; return 1; fi
  if [ ${#v} -gt 150 ]; then echo "[!] Too long (max 150 characters)." >&2; return 1; fi
  if echo "$v" | grep -qE '^[0-9]+$'; then echo "[!] Cannot be only numbers." >&2; return 1; fi
  if ! echo "$v" | grep -qE '[a-zA-Z]'; then echo "[!] Must contain letters." >&2; return 1; fi
  echo "$v"
  return 0
}
gap_name_prompt() {
  local label="$1"
  local var="$2"
  while true; do
    gap_prompt "$label" "$var"
    eval "local val=\$$var"
    norm=$(gap_validate_name "$val") || continue
    printf -v "$var" '%s' "$norm"
    break
  done
}
gap_institute_prompt() {
  local label="$1"
  local var="$2"
  while true; do
    gap_prompt "$label" "$var"
    eval "local val=\$$var"
    norm=$(gap_validate_institute "$val") || continue
    printf -v "$var" '%s' "$norm"
    break
  done
}
gap_email_prompt() {
  local label="$1"
  local var="$2"
  while true; do
    gap_prompt "$label" "$var"
    eval "local val=\$$var"
    norm=$(gap_validate_email "$val") || continue
    printf -v "$var" '%s' "$norm"
    break
  done
}
gap_date_valid() {
  local bday="$1"
  if date -d "$bday" +%Y-%m-%d >/dev/null 2>&1; then return 0; fi
  if date -j -f "%Y-%m-%d" "$bday" "+%Y-%m-%d" >/dev/null 2>&1; then return 0; fi
  return 1
}
gap_validate_bday() {
  local raw="$1"
  local bday
  bday=$(gap_trim "$raw")
  if [ ${#bday} -ne 10 ]; then
    echo "[!] Birthday must be YYYY-MM-DD." >&2
    return 1
  fi
  case "$bday" in
    [0-9][0-9][0-9][0-9]-[0-9][0-9]-[0-9][0-9]) ;;
    *)
      echo "[!] Birthday must be YYYY-MM-DD." >&2
      return 1
      ;;
  esac
  if ! gap_date_valid "$bday"; then
    echo "[!] Invalid calendar date." >&2
    return 1
  fi
  local now y m d by bm bd age
  now=$(date +%Y-%m-%d 2>/dev/null) || {
    echo "[!] Cannot read system date." >&2
    return 1
  }
  y=${now:0:4}; m=$((10#${now:5:2})); d=$((10#${now:8:2}))
  by=${bday:0:4}; bm=$((10#${bday:5:2})); bd=$((10#${bday:8:2}))
  age=$((y - by))
  if [ "$m" -lt "$bm" ]; then age=$((age - 1))
  elif [ "$m" -eq "$bm" ] && [ "$d" -lt "$bd" ]; then age=$((age - 1)); fi
  if [ "$age" -lt 18 ]; then echo "[!] Must be at least 18 years old." >&2; return 1; fi
  if [ "$age" -gt 30 ]; then echo "[!] Must be 30 years old or younger." >&2; return 1; fi
  printf '%s' "$bday"
  return 0
}
gap_validate_phone() {
  local raw="$1"
  local p
  p=$(gap_trim "$raw")
  if [[ "$p" =~ ^(\+94|0)?7[0-9]{8}$ ]]; then
    echo "$p"
    return 0
  fi
  echo "[!] Invalid phone format. Use a Sri Lankan number (e.g. 07XXXXXXXX or +947XXXXXXXX)." >&2
  return 1
}
gap_read_birthday() {
  read -r -p "Birthday (YYYY-MM-DD): " bday_raw < /dev/tty || true
  bday_raw=$(gap_trim "$bday_raw")
  printf '%s' "$bday_raw"
}
gap_collect_member() {
  local prefix="$1"
  gap_name_prompt "${prefix} Full Name" M_NAME
  gap_email_prompt "${prefix} Email" M_EMAIL
  while true; do
    gap_prompt "${prefix} Phone (07xxxxxxxx)" M_PHONE
    norm_phone=$(gap_validate_phone "$M_PHONE") || continue
    M_PHONE="$norm_phone"
    break
  done
  while true; do
    M_BDAY=$(gap_read_birthday)
    norm=$(gap_validate_bday "$M_BDAY") || continue
    M_BDAY="$norm"
    break
  done
  local em
  em=$(printf '%s' "$M_EMAIL" | tr '[:upper:]' '[:lower:]')
  if [ -z "$MEMBERS_JSON" ]; then
    MEMBERS_JSON="{\"name\":\"$(gap_json_escape "$M_NAME")\",\"email\":\"$(gap_json_escape "$em")\",\"phone\":\"$(gap_json_escape "$M_PHONE")\",\"birthday\":\"$M_BDAY\"}"
  else
    MEMBERS_JSON="$MEMBERS_JSON,{\"name\":\"$(gap_json_escape "$M_NAME")\",\"email\":\"$(gap_json_escape "$em")\",\"phone\":\"$(gap_json_escape "$M_PHONE")\",\"birthday\":\"$M_BDAY\"}"
  fi
}
gap_progress_bar() {
  local steps=("Analyzing bandwidth..." "Encrypting payload..." "Routing through secure tunnel..." "Transmitting registration packet...")
  local width=30
  for step in "${steps[@]}"; do
    echo -e "\n\033[1;30m[*] $step\033[0m"
    for ((i=0; i<=width; i++)); do
      local p=$((i * 100 / width))
      local bar=""
      for ((j=0; j<i; j++)); do bar="${bar}#"; done
      for ((j=i; j<width; j++)); do bar="${bar}."; done
      printf "\r\033[0;32m[%s] %d%%\033[0m" "$bar" "$p"
      sleep 0.02
    done
    echo ""
  done
}
# --- Deadline Countdown ---
if [ -n "$DEADLINE" ]; then
  deadline_ts=$(date -d "$DEADLINE" +%s 2>/dev/null) || deadline_ts=$(date -j -f "%Y-%m-%d %H:%M:%S" "$DEADLINE" +%s 2>/dev/null) || deadline_ts=""
  if [ -n "$deadline_ts" ]; then
    now_ts=$(date +%s)
    remaining=$((deadline_ts - now_ts))
    if [ "$remaining" -gt 0 ]; then
      days=$((remaining / 86400))
      hours=$(( (remaining % 86400) / 3600 ))
      mins=$(( (remaining % 3600) / 60 ))
      echo -e "\033[1;33m[*] Registration closes in ${days}d ${hours}h ${mins}m\033[0m"
    else
      echo -e "\033[0;31m[!] Registration deadline has passed.\033[0m"
      read -r -p "Press Enter to exit..." _ < /dev/tty
      exit 0
    fi
  fi
fi
echo -e "\033[1;30m(Press Ctrl+C at any time to cancel)\033[0m"
echo ""
echo -e "\033[0;32m[ENROLLMENT] Secure registration channel\033[0m"
echo ""
ENROLLMENT_DONE=0
while [ "$ENROLLMENT_DONE" -eq 0 ]; do
MEMBERS_JSON=""
gap_name_prompt "Full Name" LEAD_NAME
gap_email_prompt "Email" LEAD_EMAIL
while true; do
  gap_prompt "Phone (07xxxxxxxx)" LEAD_PHONE
  norm_phone=$(gap_validate_phone "$LEAD_PHONE") || continue
  LEAD_PHONE="$norm_phone"
  break
done
while true; do
  LEAD_BDAY=$(gap_read_birthday)
  norm=$(gap_validate_bday "$LEAD_BDAY") || continue
  LEAD_BDAY="$norm"
  break
done
LEAD_EMAIL=$(printf '%s' "$LEAD_EMAIL" | tr '[:upper:]' '[:lower:]')
while true; do
  read -r -p "Confirm Email: $LEAD_EMAIL - correct? [Y/N]: " CE < /dev/tty || true
  CE=$(gap_trim "$CE")
  case "$CE" in
    [Yy]* ) break ;;
    [Nn]* ) gap_email_prompt "Email" LEAD_EMAIL; LEAD_EMAIL=$(printf '%s' "$LEAD_EMAIL" | tr '[:upper:]' '[:lower:]') ;;
  esac
done
while true; do
  echo "Student status: [1] Undergraduate  [2] School leaver"
  read -r -p "Select [1/2]: " ST < /dev/tty || true
  ST=$(gap_trim "$ST")
  case "$ST" in
    1) LEAD_ST="undergraduate"; gap_institute_prompt "Institute name" LEAD_PLACE; break ;;
    2) LEAD_ST="school_leaver"; gap_institute_prompt "School name" LEAD_PLACE; break ;;
    *) echo "[!] Enter 1 or 2." ;;
  esac
done
while true; do
  echo "Team: [1] Alone  [2] Team (max 5 including you)"
  read -r -p "Select [1/2]: " TM < /dev/tty || true
  TM=$(gap_trim "$TM")
  case "$TM" in
    1) TEAM_MODE="alone"; break ;;
    2) TEAM_MODE="team"; break ;;
    *) echo "[!] Enter 1 or 2." ;;
  esac
done
if [ "$TEAM_MODE" = "team" ]; then
  while true; do
    read -r -p "How many additional members (1-4)? " MCOUNT < /dev/tty || true
    MCOUNT=$(gap_trim "$MCOUNT")
    case "$MCOUNT" in
      1|2|3|4) break ;;
      *) echo "[!] Enter a number between 1 and 4." ;;
    esac
  done
  mi=0
  while [ "$mi" -lt "$MCOUNT" ]; do
    echo ""
    echo "--- Team member $((mi+1)) ---"
    gap_collect_member "Member"
    mi=$((mi+1))
  done
fi
if [ -n "$MEMBERS_JSON" ]; then
  MEMBERS_JSON="[$MEMBERS_JSON]"
else
  MEMBERS_JSON="[]"
fi
echo ""
echo -e "\033[0;36m--- REGISTRATION SUMMARY ---\033[0m"
echo "Name    : $LEAD_NAME"
echo "Email   : $LEAD_EMAIL"
echo "Phone   : $LEAD_PHONE"
echo "Birthday: $LEAD_BDAY"
echo "Status  : $LEAD_ST ($LEAD_PLACE)"
if [ "$TEAM_MODE" = "team" ]; then
  echo "Team    : $MCOUNT member(s)"
else
  echo "Team    : Solo"
fi
echo -e "\033[0;36m----------------------------\033[0m"
echo -e "\033[1;33mNOTE: Upon confirmation, an email containing the above information will be shared to all the given emails.\033[0m"
echo ""
while true; do
  read -r -p "[Y] Confirm  [R] Restart  [N] Cancel: " CONFIRM < /dev/tty || true
  CONFIRM=$(gap_trim "$CONFIRM")
  case "$CONFIRM" in
    [Yy]* )
      ENROLLMENT_DONE=1
      echo -e "\033[1;30m[*] Synchronizing with GAP database...\033[0m"
      sleep 0.4
      echo -e "\033[1;30m[*] Encrypting biometric footprint...\033[0m"
      sleep 0.4
      break
      ;;
    [Rr]* )
      echo -e "\033[1;33m\n[*] Restarting enrollment...\033[0m"
      echo ""
      break
      ;;
    [Nn]* )
      echo -e "\033[0;31m\n[!] Registration cancelled.\033[0m"
      read -r -p "Press Enter to exit..." _ < /dev/tty
      exit 0
      ;;
  esac
done
done
LEAD_EMAIL_LC=$(printf '%s' "$LEAD_EMAIL" | tr '[:upper:]' '[:lower:]')
PAYLOAD="{\"name\":\"$(gap_json_escape "$LEAD_NAME")\",\"email\":\"$(gap_json_escape "$LEAD_EMAIL_LC")\",\"phone\":\"$(gap_json_escape "$LEAD_PHONE")\",\"birthday\":\"$LEAD_BDAY\",\"student_type\":\"$LEAD_ST\",\"institute_or_school\":\"$(gap_json_escape "$LEAD_PLACE")\",\"team_mode\":\"$TEAM_MODE\",\"source\":\"mac_terminal\",\"members\":$MEMBERS_JSON}"
gap_progress_bar
RESP=$(curl -sS -X POST -H "Content-Type: application/json" -H "User-Agent: curl/7.88.1" --data-binary "$PAYLOAD" "$REGISTER_URL")
REG_ID=$(printf '%s' "$RESP" | sed -n 's/.*"registration_id"[[:space:]]*:[[:space:]]*"\([^"]*\)".*/\1/p' | head -n1)
PENDING=$(printf '%s' "$RESP" | grep -c '"pending"[[:space:]]*:[[:space:]]*true')
echo "$RESP" | grep -q '"ok":true' || {
  if [ "$PENDING" -ge 1 ] && [ -n "$REG_ID" ]; then
    echo -e "\033[1;33m[*] Pending verification — check email or continue below.\033[0m"
  else
    if echo "$RESP" | grep -q '"pending":true'; then
       echo -e "\033[1;33m\n[*] Email pending verification. Verification resent.\033[0m"
       REG_ID=$(echo "$RESP" | sed -n 's/.*"registration_id"[[:space:]]*:[[:space:]]*"\([^"]*\)".*/\1/p')
    else
       echo -e "\033[0;31m\n[CRITICAL ERROR] Registration rejected:\033[0m"
       ERRORS=$(echo "$RESP" | sed -n 's/.*"errors"[[:space:]]*:[[:space:]]*\[\(.*\)\].*/\1/p' | sed 's/"//g' | sed 's/,/\n>> /g')
       if [ -n "$ERRORS" ]; then
         echo -e "\033[0;31m>> $ERRORS\033[0m"
       else
         MSG=$(echo "$RESP" | sed -n 's/.*"error"[[:space:]]*:[[:space:]]*"\([^"]*\)".*/\1/p')
         echo -e "\033[0;31m>> ${MSG:-Unknown error}\033[0m"
       fi
       echo -e "\033[0;36m\nFor inquiries/support:\033[0m"
       echo -e "\033[0;36mWhatsApp: $SUPPORT_WHATSAPP\033[0m"
       echo -e "\033[0;36mEmail   : $SUPPORT_EMAIL\033[0m"
       echo -e "\033[0;31m\n>> Please resolve this issue and try again.\033[0m"
       read -r -p "Press Enter to exit..." _ < /dev/tty
       exit 1
    fi
  fi
}
echo -e "\033[0;32m[OK] Packet received. Check email for OTP and verification link.\033[0m"
echo ""
echo -e "\033[1;30mEnter the 6-digit OTP sent to your email, type 'resend', or paste your completion code.\033[0m"
while true; do
  read -r -p "> " OTP_IN < /dev/tty || true
  OTP_IN=$(gap_trim "$OTP_IN")
  if [ -z "$OTP_IN" ]; then continue; fi
  if [ "$OTP_IN" = "exit" ] || [ "$OTP_IN" = "quit" ]; then
    echo "[*] Session terminated."
    exit 0
  fi
  if [ "$OTP_IN" = "resend" ]; then
    curl -sS -X POST -H "Content-Type: application/json" -H "User-Agent: curl/7.88.1" \
      --data "{\"action\":\"resend\",\"registration_id\":\"$REG_ID\"}" "$VERIFY_URL" >/dev/null 2>&1
    echo "[*] OTP resent. Check your email."
    continue
  fi
  OTP_DIGITS=$(printf '%s' "$OTP_IN" | tr -cd '0-9')
  if [ "${#OTP_DIGITS}" -ge 6 ]; then
    VJSON="{\"registration_id\":\"$REG_ID\",\"otp\":\"$OTP_DIGITS\"}"
  else
    VJSON="{\"registration_id\":\"$REG_ID\",\"token\":\"$(gap_json_escape "$OTP_IN")\"}"
  fi
  VRESP=$(curl -sS -X POST -H "Content-Type: application/json" -H "User-Agent: curl/7.88.1" --data "$VJSON" "$VERIFY_URL")
  echo -e "\033[1;30m[*] Bypassing security gate...\033[0m"
  sleep 0.5
  echo -e "\033[1;30m[*] Decrypting access token...\033[0m"
  sleep 0.3
  echo "$VRESP" | grep -q '"ok":true' && {
    clear
    echo ""
    echo -e "\033[0;32m################################################\033[0m"
    echo -e "\033[0;32m  ACCESS GRANTED - REGISTRATION VERIFIED\033[0m"
    echo -e "\033[0;32m################################################\033[0m"
    echo -e "\nWelcome to UNSCRYPTED.\n"
    RID=$(echo "$VRESP" | sed -n 's/.*"registration_id"[[:space:]]*:[[:space:]]*"\([^"]*\)".*/\1/p')
    CODE=$(echo "$VRESP" | sed -n 's/.*"completion_code"[[:space:]]*:[[:space:]]*"\([^"]*\)".*/\1/p')
    echo "Registration ID : $RID"
    echo -e "Completion Code : \033[1;37m$CODE\033[0m"
    echo -e "\n[*] Generating access QR code..."
    ESC_NAME=$(echo "$LEAD_NAME" | sed 's/ /%20/g')
    QR_DATA="$SITE_BASE/clearance/$CODE?id=$RID&name=$ESC_NAME"
    curl -s "https://qrenco.de/$QR_DATA" | while IFS= read -r line || [ -n "$line" ]; do
        echo "$line"
        sleep 0.065
    done
    echo -e "\n\033[1;33mIndividual QR codes for other team members have been sent to their respective emails.\033[0m"
    echo -e "\nKeep this code safe. You will need it for on-site check-in."
    echo "Venue  : SquareHub (Pvt) Ltd (210 Havelock Rd, Colombo)"
    echo "Date   : 24th May"
    echo "Time   : 09:00 AM - 04:30 PM"
    echo -e "\nCheck your email for the preparation guide and setups."
    echo -e "\nFor inquiries:"
    echo "WhatsApp: $SUPPORT_WHATSAPP"
    echo "Email   : $SUPPORT_EMAIL"
    echo -e "\n================================================"
    break
  }
  VMSG=$(echo "$VRESP" | sed -n 's/.*"error"[[:space:]]*:[[:space:]]*"\([^"]*\)".*/\1/p')
  ATTEMPTS=$(echo "$VRESP" | sed -n 's/.*"attempts_remaining"[[:space:]]*:[[:space:]]*\([0-9]*\).*/\1/p')
  if [ -n "$ATTEMPTS" ]; then
    VMSG="$VMSG ($ATTEMPTS attempts remaining)"
  fi
  echo -e "\033[0;31m[!]\033[0m ${VMSG:-Verification failed}"
done
read -r -p "Press Enter to exit..." _ < /dev/tty
clear
BASH;
}
