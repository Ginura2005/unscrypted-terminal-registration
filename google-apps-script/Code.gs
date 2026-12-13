/**
 * UNSCRYPTED registration - Google Apps Script Web App
 *
 * Script Properties (Project Settings > Script properties):
 *   REGISTRATION_SECRET  shared secret, must match web/config.php
 *   SITE_BASE            public site URL, used to build clearance QR links
 *   SUPPORT_EMAIL        contact shown in confirmation emails
 *   SUPPORT_WHATSAPP     contact shown in confirmation emails
 */

function prop_(name, fallback) {
  var v = PropertiesService.getScriptProperties().getProperty(name);
  return v ? v : (fallback || '');
}


var REG_HEADERS = {
  registration_id: 0,
  team_id: 1,
  role: 2,
  name: 3,
  email: 4,
  phone: 5,
  birthday: 6,
  student_type: 7,
  institute_or_school: 8,
  team_mode: 9,
  verified: 10,
  verified_at: 11,
  created_at: 12,
  source: 13,
  attended: 14,
  attended_at: 15
};

var VER_HEADERS = {
  registration_id: 0,
  email: 1,
  token: 2,
  otp_hash: 3,
  expires_at: 4,
  attempts: 5,
  used: 6,
  last_sent_at: 7,
};

function doPost(e) {
  try {
    var payload = {};
    if (e && e.postData && e.postData.contents) {
      payload = JSON.parse(e.postData.contents);
    }
    assertSecretPayload(payload);
    var action = payload.action || '';
    switch (action) {
      case 'submit_registration':
        return jsonOut(handleSubmit(payload));
      case 'send_verification':
        return jsonOut(handleSendVerification(payload));
      case 'confirm_verification':
        return jsonOut(handleConfirm(payload));
      case 'mark_attendance':
        return jsonOut(handleMarkAttendance(payload));
      default:
        return jsonOut({ ok: false, error: 'Unknown action.' });
    }
  } catch (err) {
    return jsonOut({ ok: false, error: String(err.message || err) });
  }
}

function doGet() {
  return jsonOut({ ok: true, service: 'unscrypted-registration' });
}

function jsonOut(obj) {
  return ContentService.createTextOutput(JSON.stringify(obj)).setMimeType(
    ContentService.MimeType.JSON
  );
}

function assertSecretPayload(payload) {
  var req = PropertiesService.getScriptProperties().getProperty('REGISTRATION_SECRET');
  if (!req) return;
  if (payload.registration_secret !== req) {
    throw new Error('Unauthorized');
  }
}

function handleSubmit(payload) {
  var lead = payload.lead || {};
  var members = payload.members || [];
  var source = payload.source || 'mac_terminal';
  var email = normalizeEmail(lead.email);
  if (!email) return { ok: false, error: 'Invalid lead email.' };

  var regSheet = getRegSheet();
  var data = regSheet.getDataRange().getValues();
  for (var i = 1; i < data.length; i++) {
    var rowEmail = normalizeEmail(data[i][REG_HEADERS.email]);
    var verified = String(data[i][REG_HEADERS.verified]).toLowerCase() === 'true';
    if (rowEmail === email && verified) {
      return { ok: false, error: 'Email already registered.' };
    }
    if (rowEmail === email && !verified) {
      var rid = data[i][REG_HEADERS.registration_id];
      sendVerificationEmail_(rid, email, payload.site_base, payload.otp_expiry_minutes || 20, true, payload.verify_path);
      return {
        ok: false,
        pending: true,
        registration_id: rid,
        error: 'Email pending verification. Verification resent.',
      };
    }
  }

  var registrationId = Utilities.getUuid();
  var teamId = members.length > 0 ? Utilities.getUuid() : '';
  var teamMode = lead.team_mode || 'alone';
  var now = new Date().toISOString();

  var rows = [];
  rows.push(buildRegRow(registrationId, teamId, 'lead', lead, teamMode, false, now, source));
  for (var m = 0; m < members.length; m++) {
    rows.push(buildRegRow(registrationId, teamId, 'member', members[m], teamMode, false, now, source));
  }
  var startRow = regSheet.getLastRow() + 1;
  regSheet.getRange(startRow, 1, rows.length, rows[0].length).setValues(rows);

  sendVerificationEmail_(registrationId, email, payload.site_base, payload.otp_expiry_minutes || 20, true, payload.verify_path);
  return {
    ok: true,
    registration_id: registrationId,
    message: 'Registration received. Check email for OTP and verification link.',
  };
}

function handleSendVerification(payload) {
  var rid = payload.registration_id;
  if (!rid) return { ok: false, error: 'registration_id required.' };
  var email = findLeadEmail_(rid);
  if (!email) return { ok: false, error: 'Registration not found.' };
  if (payload.resend) {
    var verSheet = getVerSheet();
    var vdata = verSheet.getDataRange().getValues();
    for (var i = 1; i < vdata.length; i++) {
      if (vdata[i][VER_HEADERS.registration_id] === rid) {
        var last = vdata[i][VER_HEADERS.last_sent_at];
        var cooldown = (payload.cooldown_seconds || 60) * 1000;
        if (last && new Date().getTime() - new Date(last).getTime() < cooldown) {
          return { ok: false, error: 'Wait before resending.' };
        }
        break;
      }
    }
  }
  sendVerificationEmail_(rid, email, payload.site_base, payload.otp_expiry_minutes || 20, true, payload.verify_path);
  return { ok: true, message: 'Verification email sent.' };
}

function handleConfirm(payload) {
  var via = payload.via || 'terminal';
  var verSheet = getVerSheet();
  var vdata = verSheet.getDataRange().getValues();
  var rowIndex = -1;
  var record = null;

  if (payload.token) {
    var rid = payload.registration_id;
    for (var i = 1; i < vdata.length; i++) {
      var recordRid = vdata[i][VER_HEADERS.registration_id];
      // Check if token matches UUID (magic link) OR matches the calculated completion code
      var isMagicLink = String(vdata[i][VER_HEADERS.token]) === String(payload.token);
      var isCompletionCode = (rid && recordRid === rid && generateCompletionCode_(rid) === String(payload.token).toUpperCase());

      if (isMagicLink || isCompletionCode) {
        rowIndex = i + 1;
        record = vdata[i];
        break;
      }
    }
    if (!record) return { ok: false, error: 'Invalid OTP, Completion Code, or expired link.' };
  } else {
    var rid = payload.registration_id;
    for (var j = 1; j < vdata.length; j++) {
      if (vdata[j][VER_HEADERS.registration_id] === rid) {
        rowIndex = j + 1;
        record = vdata[j];
        break;
      }
    }
    if (!record) return { ok: false, error: 'Verification record not found.' };
  }

  if (String(record[VER_HEADERS.used]).toLowerCase() === 'true') {
    return {
      ok: true,
      message: 'Already verified.',
      completion_code: generateCompletionCode_(record[VER_HEADERS.registration_id]),
    };
  }

  var expires = new Date(record[VER_HEADERS.expires_at]);
  if (new Date() > expires) {
    return { ok: false, error: 'OTP expired. Request resend from terminal.' };
  }

  if (via === 'terminal' && payload.otp) {
    var attempts = parseInt(record[VER_HEADERS.attempts], 10) || 0;
    var maxAttempts = payload.max_attempts || 3;
    if (attempts >= maxAttempts) {
      return { ok: false, error: 'Too many attempts.', locked: true };
    }
    var hash = Utilities.base64Encode(
      Utilities.computeDigest(Utilities.DigestAlgorithm.SHA_256, String(payload.otp))
    );
    if (hash !== String(record[VER_HEADERS.otp_hash])) {
      attempts++;
      verSheet.getRange(rowIndex, VER_HEADERS.attempts + 1).setValue(attempts);
      if (attempts >= maxAttempts) {
        return { ok: false, error: 'Too many attempts.', locked: true, attempts_remaining: 0 };
      }
      return {
        ok: false,
        error: 'Invalid OTP.',
        attempts_remaining: maxAttempts - attempts,
      };
    }
  } else if (via === 'link' && payload.token) {
    // validated by token lookup
  } else if (via === 'terminal' && payload.token) {
    if (String(record[VER_HEADERS.token]) !== String(payload.token)) {
      return { ok: false, error: 'Invalid token.' };
    }
  } else if (via !== 'link') {
    return { ok: false, error: 'Provide otp or token.' };
  }

  var registrationId = record[VER_HEADERS.registration_id];
  markVerified_(registrationId);
  verSheet.getRange(rowIndex, VER_HEADERS.used + 1).setValue('true');
  
  sendConfirmationEmail_(registrationId);

  return {
    ok: true,
    message: 'ACCESS GRANTED. Registration verified.',
    completion_code: generateCompletionCode_(registrationId),
  };
}

function buildRegRow(registrationId, teamId, role, person, teamMode, verified, createdAt, source) {
  return [
    registrationId,
    teamId,
    role,
    person.name || '',
    normalizeEmail(person.email),
    person.phone || '',
    person.birthday || '',
    person.student_type || '',
    person.institute_or_school || '',
    teamMode,
    verified ? 'true' : 'false',
    '',
    createdAt,
    source,
  ];
}

function sendVerificationEmail_(registrationId, email, siteBase, expiryMinutes, invalidateOld, verifyPath) {
  if (invalidateOld) {
    invalidateVerificationRows_(registrationId);
  }
  var otp = String(Math.floor(100000 + Math.random() * 900000));
  var token = Utilities.getUuid().replace(/-/g, '');
  var hash = Utilities.base64Encode(
    Utilities.computeDigest(Utilities.DigestAlgorithm.SHA_256, otp)
  );
  var expires = new Date();
  expires.setMinutes(expires.getMinutes() + (expiryMinutes || 20));
  var completionCode = generateCompletionCode_(registrationId);
  getVerSheet().appendRow([
    registrationId,
    email,
    token,
    hash,
    expires.toISOString(),
    0,
    'false',
    new Date().toISOString(),
  ]);
  var verifyFile = verifyPath || 'verify.php';
  var link = (siteBase || '').replace(/\/$/, '') + '/' + verifyFile + '?token=' + token;
  
  var html = '<div style="font-family: Arial, sans-serif; color: #333; max-width: 500px; margin: 0 auto; border: 1px solid #ccc; border-radius: 8px; padding: 25px; text-align: center;">';
  html += '<h2 style="color: #008800;">UNSCRYPTED Verification Code</h2>';
  html += '<p>Your one-time password (OTP) for registration is:</p>';
  html += '<div style="font-size: 32px; font-weight: bold; background: #f0f0f0; padding: 15px; margin: 20px 0; border-radius: 6px; letter-spacing: 5px; color: #000; border: 1px dashed #999;">' + otp + '</div>';
  html += '<p style="font-size: 14px; color: #666;">Expires in ' + expiryMinutes + ' minutes.</p>';
  html += '<hr style="border: none; border-top: 1px solid #eee; margin: 25px 0;" />';
  html += '<p>Or click the button below to verify automatically:</p>';
  html += '<a href="' + link + '" style="background-color: #008800; color: #fff; padding: 12px 24px; text-decoration: none; border-radius: 6px; font-weight: bold; display: inline-block; margin-top: 10px;">Verify Registration</a>';
  html += '<p style="font-size: 12px; color: #999; margin-top: 25px;">If you did not request this, please ignore this email.</p>';
  html += '</div>';

  MailApp.sendEmail({
    to: email,
    subject: 'UNSCRYPTED — Verify your registration',
    htmlBody: html,
    body: 'UNSCRYPTED Verification Code: ' + otp + '\n\nVerify via link: ' + link
  });
  
  return { token: token, completion_code: completionCode };
}

function sendConfirmationEmail_(registrationId) {
  var data = getRegSheet().getDataRange().getValues();
  var lead = null;
  var members = [];
  var teamMode = 'alone';
  
  for (var i = 1; i < data.length; i++) {
    if (data[i][REG_HEADERS.registration_id] === registrationId) {
      var row = {
        name: data[i][REG_HEADERS.name],
        email: normalizeEmail(data[i][REG_HEADERS.email]),
        role: data[i][REG_HEADERS.role]
      };
      if (row.role === 'lead') lead = row;
      else members.push(row);
      teamMode = data[i][REG_HEADERS.team_mode];
    }
  }
  
  if (!lead) return;
  
  var completionCode = generateCompletionCode_(registrationId);
  var calendarLink = 'https://www.google.com/calendar/render?action=TEMPLATE&text=UNSCRYPTED+Hackathon&dates=20260524T033000Z/20260524T110000Z&details=Venue:+SquareHub+(Pvt)+Ltd,+210+Havelock+Rd,+Colombo&location=SquareHub+(Pvt)+Ltd,+210+Havelock+Rd,+Colombo';

  function buildHtmlBody(recipientName) {
    var html = '<div style="font-family: Arial, sans-serif; color: #333; max-width: 600px; margin: 0 auto; border: 1px solid #ccc; border-radius: 8px; padding: 20px;">';
    html += '<h2 style="color: #008800; text-align: center;">UNSCRYPTED Hackathon</h2>';
    html += '<p><strong>ACCESS GRANTED - REGISTRATION VERIFIED</strong></p>';
    html += '<p>Welcome to UNSCRYPTED, ' + recipientName + '.</p>';
    html += '<p><strong>Completion Code:</strong> <span style="background: #eee; padding: 4px 8px; border-radius: 4px; font-family: monospace; font-size: 16px;">' + completionCode + '</span></p>';
    html += '<p>Keep this code safe. You will need it for on-site check-in.</p>';
    
    html += '<h3>Event Details</h3>';
    html += '<ul>';
    html += '<li><strong>Venue:</strong> SquareHub (Pvt) Ltd (210 Havelock Rd, Colombo)</li>';
    html += '<li><strong>Date:</strong> 24th May 2026 (Sunday)</li>';
    html += '<li><strong>Time:</strong> 09:00 AM - 04:30 PM</li>';
    html += '</ul>';
    
    html += '<div style="text-align: center; margin: 30px 0;">';
    html += '<a href="' + calendarLink + '" style="background-color: #008800; color: #fff; padding: 12px 24px; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 16px;">Add to Google Calendar</a>';
    html += '</div>';
    
    var qrData = prop_('SITE_BASE', 'https://unscrypted.thegenerationalpha.com').replace(/\/$/, '') + '/clearance/' + completionCode + '?id=' + registrationId + '&name=' + encodeURIComponent(recipientName);
    var qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' + encodeURIComponent(qrData);
    
    html += '<div style="text-align: center; margin: 30px 0; background-color: #f9f9f9; padding: 20px; border-radius: 8px;">';
    html += '<p style="margin-bottom: 10px; font-weight: bold; color: #333;">Your Access QR Code (' + recipientName + ')</p>';
    html += '<img src="' + qrUrl + '" alt="Access QR Code" style="border: 4px solid #fff; box-shadow: 0 2px 10px rgba(0,0,0,0.1);" />';
    html += '<p style="font-size: 12px; color: #777; margin-top: 10px;">Team ID: ' + registrationId + '</p>';
    html += '</div>';
    
    html += '<h3>Registration Summary</h3>';
    html += '<p><strong>Lead:</strong> ' + lead.name + ' (' + lead.email + ')</p>';
    if (teamMode === 'team' && members.length > 0) {
      html += '<p><strong>Team Members:</strong></p>';
      html += '<ul>';
      for (var m = 0; m < members.length; m++) {
        html += '<li>' + members[m].name + ' (' + members[m].email + ')</li>';
      }
      html += '</ul>';
    } else {
      html += '<p><strong>Team:</strong> Solo</p>';
    }
    
    html += '<hr style="border: none; border-top: 1px solid #eee; margin: 30px 0;" />';
    html += '<p>Check your email for the preparation guide and setups prior to the event.</p>';
    html += '<p><strong>For inquiries:</strong><br>WhatsApp: ' + prop_('SUPPORT_WHATSAPP') + '<br>Email: ' + prop_('SUPPORT_EMAIL') + '</p>';
    html += '</div>';
    return html;
  }

  MailApp.sendEmail({
    to: lead.email,
    subject: 'UNSCRYPTED — Registration Confirmed',
    htmlBody: buildHtmlBody(lead.name)
  });

  for (var m = 0; m < members.length; m++) {
    MailApp.sendEmail({
      to: members[m].email,
      subject: 'UNSCRYPTED — Registration Confirmed',
      htmlBody: buildHtmlBody(members[m].name)
    });
  }
}

function invalidateVerificationRows_(registrationId) {
  var verSheet = getVerSheet();
  var data = verSheet.getDataRange().getValues();
  for (var i = 1; i < data.length; i++) {
    if (data[i][VER_HEADERS.registration_id] === registrationId) {
      verSheet.getRange(i + 1, VER_HEADERS.used + 1).setValue('true');
    }
  }
}

function markVerified_(registrationId) {
  var regSheet = getRegSheet();
  var data = regSheet.getDataRange().getValues();
  var now = new Date().toISOString();
  for (var i = 1; i < data.length; i++) {
    if (data[i][REG_HEADERS.registration_id] === registrationId) {
      regSheet.getRange(i + 1, REG_HEADERS.verified + 1).setValue('true');
      regSheet.getRange(i + 1, REG_HEADERS.verified_at + 1).setValue(now);
    }
  }
}

function findLeadEmail_(registrationId) {
  var data = getRegSheet().getDataRange().getValues();
  for (var i = 1; i < data.length; i++) {
    if (
      data[i][REG_HEADERS.registration_id] === registrationId &&
      data[i][REG_HEADERS.role] === 'lead'
    ) {
      return normalizeEmail(data[i][REG_HEADERS.email]);
    }
  }
  return null;
}

function generateCompletionCode_(registrationId) {
  var secret = PropertiesService.getScriptProperties().getProperty('REGISTRATION_SECRET') || '';
  var raw = Utilities.computeDigest(
    Utilities.DigestAlgorithm.SHA_256,
    registrationId + secret
  );
  var hex = raw
    .map(function (b) {
      var v = (b < 0 ? b + 256 : b).toString(16);
      return v.length === 1 ? '0' + v : v;
    })
    .join('');
  return hex.substring(0, 8).toUpperCase();
}

function normalizeEmail(email) {
  return String(email || '')
    .trim()
    .toLowerCase();
}

function getRegSheet() {
  var ss = SpreadsheetApp.getActiveSpreadsheet();
  var sheet = ss.getSheetByName('Registrations');
  if (!sheet) {
    sheet = ss.insertSheet('Registrations');
    sheet.appendRow([
      'registration_id',
      'team_id',
      'role',
      'name',
      'email',
      'phone',
      'birthday',
      'student_type',
      'institute_or_school',
      'team_mode',
      'verified',
      'verified_at',
      'created_at',
      'source',
      'attended',
      'attended_at',
    ]);
  }
  return sheet;
}

function getVerSheet() {
  var ss = SpreadsheetApp.getActiveSpreadsheet();
  var sheet = ss.getSheetByName('Verification');
  if (!sheet) {
    sheet = ss.insertSheet('Verification');
    sheet.appendRow([
      'registration_id',
      'email',
      'token',
      'otp_hash',
      'expires_at',
      'attempts',
      'used',
      'last_sent_at',
    ]);
  }
  return sheet;
}
function handleMarkAttendance(payload) {
  var registrationId = payload.registration_id;
  var name = payload.name;
  var sheet = getRegSheet();
  var data = sheet.getDataRange().getValues();
  
  var found = false;
  var alreadyMarked = false;
  var markedCount = 0;
  
  for (var i = 1; i < data.length; i++) {
    if (data[i][REG_HEADERS.registration_id] === registrationId) {
      found = true;
      if (data[i][REG_HEADERS.attended] === 'true' || data[i][REG_HEADERS.attended] === true) {
        alreadyMarked = true;
      } else {
        sheet.getRange(i + 1, REG_HEADERS.attended + 1).setValue('true');
        sheet.getRange(i + 1, REG_HEADERS.attended_at + 1).setValue(new Date().toISOString());
        markedCount++;
      }
    }
  }
  
  if (!found) {
    return { ok: false, error: 'Registration record not found for ID: ' + registrationId };
  }
  if (markedCount === 0 && alreadyMarked) {
    return { ok: false, error: 'Participant(s) already marked as attended.' };
  }
  
  return { ok: true, message: 'Attendance marked for ' + markedCount + ' member(s).' };
}

function getVerifiedCount_() {
  var regSheet = getRegSheet();
  var data = regSheet.getDataRange().getValues();
  var verifiedIds = {};
  for (var i = 1; i < data.length; i++) {
    var regId = data[i][REG_HEADERS.registration_id];
    var verified = String(data[i][REG_HEADERS.verified]).toLowerCase() === 'true';
    if (regId && verified) {
      verifiedIds[regId] = true;
    }
  }
  return Object.keys(verifiedIds).length;
}
