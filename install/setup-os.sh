#!/bin/bash

# Set file contexts
semanage fcontext -a -t httpd_sys_script_exec_t "/usr/local/scripts/positlogger/cgi-bin(/.*)?"
semanage fcontext -a -t httpd_sys_content_t "/usr/local/scripts/positlogger/web(/.*)?"
restorecon -Rv /usr/local/scripts/positlogger

# Set required booleans for positlogger to function
setsebool -P httpd_can_sendmail on
setsebool -P httpd_can_network_connect on

# Configure to receive inbound mail addresses
echo "hfrc2db:        \"|/usr/local/scripts/positlogger/backend/hfrc2db.pl\"" >> /etc/aliases

# Copy the webserver configuration into place
cp ./positlogger.conf /etc/httpd/conf.d/

# Copy cron entries into place
cp ./positlogger.cron /etc/cron.d/
