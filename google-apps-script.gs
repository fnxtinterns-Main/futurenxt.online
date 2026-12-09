const SPREADSHEET_ID = '1qQ2fq1OvmWhXnEIjfR28NECcqaNO6rz8U04gueVrfq4';
const NOTIFY_EMAIL = 'india.futurenxt@gmail.com';

function doPost(e) {
  try {
    const data = e.postData && e.postData.type === 'application/json'
      ? JSON.parse(e.postData.contents)
      : e.parameter;

    const ss = SpreadsheetApp.openById(SPREADSHEET_ID);
    const type = (data.type || '').toUpperCase();
    const timestamp = Utilities.formatDate(new Date(), 'Asia/Kolkata', 'yyyy-MM-dd HH:mm:ss');

    if (type === 'AFFILIATE_PARTNER') {
      const sheet = getOrCreateSheet(ss, 'Affiliate_Partner_Applications', [
        'Timestamp', 'Reference Number', 'Full Name', 'Mobile Number', 'WhatsApp Number',
        'Email Address', 'Age Group', 'State', 'District', 'Block', 'Panchayat',
        'Village / Town', 'PIN Code', 'Partnership Level', 'Profession',
        'Business Verticals', 'Existing Network', 'Previous Experience',
        'Why Join FutureNXT', 'Additional Message', 'Preferred Meeting Type',
        'Preferred Meeting Date', 'Consent'
      ]);

      sheet.appendRow([
        timestamp,
        data.ref_no || '',
        data.name || '',
        data.mobile || '',
        data.whatsapp || '',
        data.email || '',
        data.age_group || '',
        data.state || '',
        data.district || '',
        data.block || '',
        data.panchayat || '',
        data.village || '',
        data.pincode || '',
        data.partnership_level || '',
        data.profession || '',
        data.verticals || '',
        data.existing_network || '',
        data.experience || '',
        data.why_join || '',
        data.message || '',
        data.meeting_type || '',
        data.meeting_date || '',
        data.consent || ''
      ]);

      MailApp.sendEmail({
        to: NOTIFY_EMAIL,
        subject: 'New Affiliate Partner Application [' + (data.ref_no || '') + ']: ' + (data.name || ''),
        body:
          'New FutureNXT Affiliate & Area Partner Application:\n\n' +
          'Reference No:      ' + (data.ref_no || '') + '\n' +
          'Full Name:         ' + (data.name || '') + '\n' +
          'Mobile:            ' + (data.mobile || '') + '\n' +
          'WhatsApp:          ' + (data.whatsapp || '') + '\n' +
          'Email:             ' + (data.email || '') + '\n' +
          'Location:          ' + (data.block || '') + ', ' + (data.district || '') + ', ' + (data.state || '') + ' (' + (data.pincode || '') + ')\n' +
          'Partnership Level: ' + (data.partnership_level || '') + '\n' +
          'Profession:        ' + (data.profession || '') + '\n' +
          'Verticals:         ' + (data.verticals || '') + '\n' +
          'Meeting Type:      ' + (data.meeting_type || '') + ' (' + (data.meeting_date || 'Flexible') + ')\n' +
          'Submitted At:      ' + timestamp + '\n'
      });
    } else if (type === 'AFFILIATE') {
      const sheet = getOrCreateSheet(ss, 'Affiliates', [
        'Timestamp', 'Name', 'Email', 'Phone Number', 'City', 'Track'
      ]);
      sheet.appendRow([timestamp, data.name || '', data.email || '', data.phone || '', data.city || '', data.track || '']);
      MailApp.sendEmail({
        to: NOTIFY_EMAIL,
        subject: 'New Affiliate Registration: ' + (data.name || '') + ' (' + (data.track || '') + ')',
        body: 'Name: ' + (data.name || '') + '\nPhone: ' + (data.phone || '') + '\nEmail: ' + (data.email || '') + '\nCity: ' + (data.city || '') + '\nTrack: ' + (data.track || '') + '\nSubmitted At: ' + timestamp
      });
    } else {
      const sheet = getOrCreateSheet(ss, 'Contact', [
        'Timestamp', 'Name', 'Email', 'Phone / Subject', 'Message'
      ]);
      sheet.appendRow([timestamp, data.name || '', data.email || '', data.phone || '', data.message || '']);
      MailApp.sendEmail({
        to: NOTIFY_EMAIL,
        subject: 'New Contact Inquiry: ' + (data.name || ''),
        body: 'Name: ' + (data.name || '') + '\nEmail: ' + (data.email || '') + '\nPhone/Subject: ' + (data.phone || '') + '\nMessage:\n' + (data.message || '') + '\n\nSubmitted At: ' + timestamp
      });
    }

    return ContentService
      .createTextOutput(JSON.stringify({ status: 'success' }))
      .setMimeType(ContentService.MimeType.JSON);
  } catch (err) {
    return ContentService
      .createTextOutput(JSON.stringify({ status: 'error', message: err.toString() }))
      .setMimeType(ContentService.MimeType.JSON);
  }
}

function getOrCreateSheet(ss, name, headers) {
  let sheet = ss.getSheetByName(name);
  if (!sheet) {
    sheet = ss.insertSheet(name);
    sheet.appendRow(headers);
    sheet.getRange(1, 1, 1, headers.length).setFontWeight('bold');
  }
  return sheet;
}
