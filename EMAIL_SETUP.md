# 📧 Email Setup Guide for XAMPP Portfolio

## 🚀 **Quick Setup Steps**

### **1. Start XAMPP Services**
- Open XAMPP Control Panel
- Start **Apache** and **PHP** services
- Make sure both show green status

### **2. Test PHP Mail Function**
- Open your browser
- Go to: `http://localhost/Pradeep_resume/test-email.php`
- Click "Send Test Email" button
- Check if email is received

### **3. Test Contact Form**
- Open your portfolio: `http://localhost/Pradeep_resume/index.html`
- Go to "Get In Touch" section
- Fill out the contact form
- Submit and check for success message

## ⚙️ **Configuration Files Created**

### **`contact.php`** - Main Email Handler
- Processes form submissions
- Validates input data
- Sends emails using PHP mail() function
- Returns JSON responses

### **`php.ini`** - PHP Mail Configuration
- Copy these settings to your XAMPP php.ini file
- Located at: `C:\xampp\php\php.ini`

### **`sendmail.ini`** - Alternative Mail Configuration
- For Gmail SMTP setup
- Place in: `C:\xampp\sendmail\sendmail.ini`

## 🔧 **XAMPP Mail Configuration**

### **Method 1: Basic PHP Mail (Port 25)**
1. Open `C:\xampp\php\php.ini`
2. Find `[mail function]` section
3. Update these settings:
   ```ini
   SMTP = localhost
   smtp_port = 25
   sendmail_from = pradeep.m1702@gmail.com
   ```
4. Restart Apache

### **Method 2: Gmail SMTP (Recommended)**
1. Copy `sendmail.ini` to `C:\xampp\sendmail\sendmail.ini`
2. Update with your Gmail credentials:
   ```ini
   auth_username=your-email@gmail.com
   auth_password=your-app-password
   force_sender=your-email@gmail.com
   ```
3. Restart Apache

## 📧 **Gmail App Password Setup**

### **Step 1: Enable 2-Factor Authentication**
1. Go to Google Account settings
2. Security → 2-Step Verification → Turn on

### **Step 2: Generate App Password**
1. Security → App passwords
2. Select "Mail" and "Windows Computer"
3. Copy the 16-character password
4. Use this password in `sendmail.ini`

## 🧪 **Testing Your Setup**

### **Test 1: PHP Mail Function**
```bash
http://localhost/Pradeep_resume/test-email.php
```

### **Test 2: Contact Form**
```bash
http://localhost/Pradeep_resume/index.html
```

### **Test 3: Check Browser Console**
- Press F12 → Console
- Look for success/error messages
- Check network tab for AJAX requests

## 🚨 **Common Issues & Solutions**

### **Issue: "Mail function not available"**
**Solution:** Check if PHP mail extension is enabled in php.ini

### **Issue: "Failed to send email"**
**Solutions:**
1. Check firewall settings (port 25/587)
2. Verify SMTP server settings
3. Check XAMPP error logs

### **Issue: "Network error"**
**Solutions:**
1. Ensure Apache is running
2. Check file permissions
3. Verify file paths

## 📁 **File Structure**
```
Pradeep_resume/
├── index.html          # Main portfolio
├── styles.css          # Styling
├── script.js           # JavaScript (updated)
├── contact.php         # Email backend
├── test-email.php      # Email testing
├── php.ini             # PHP configuration
├── sendmail.ini        # Sendmail configuration
└── EMAIL_SETUP.md      # This guide
```

## 🔍 **Debugging Tips**

### **Check XAMPP Logs**
- Apache logs: `C:\xampp\apache\logs\`
- PHP logs: `C:\xampp\php\logs\`
- Error logs: `C:\xampp\apache\logs\error.log`

### **Enable Error Reporting**
In `contact.php`, error reporting is already enabled for debugging.

### **Test Step by Step**
1. Test PHP mail function first
2. Test contact form submission
3. Check browser console for errors
4. Verify PHP backend responses

## 🎯 **Success Indicators**

✅ **Contact form shows "Sending..." state**
✅ **Success message appears after submission**
✅ **Form resets automatically**
✅ **Email received in your inbox**
✅ **No errors in browser console**

## 🆘 **Need Help?**

If you encounter issues:
1. Check XAMPP error logs
2. Verify all services are running
3. Test with `test-email.php` first
4. Check browser console for JavaScript errors
5. Ensure file paths are correct

## 🚀 **Next Steps**

Once email is working:
1. Customize email templates
2. Add spam protection (CAPTCHA)
3. Implement email notifications
4. Add email tracking/logging
5. Consider using external email services for production

---

**Happy Email Sending! 📧✨**


