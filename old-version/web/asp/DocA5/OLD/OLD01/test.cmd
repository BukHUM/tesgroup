remC:
remcd\Program Files (x86)\Google\Chrome\Application\
rem chrome.exe http://192.168.1.156:8010/eqmPDF/DocA5/Default2.aspx
rem chrome.exe http://localhost:51192/DocA5/Default2.aspx
start chrome "http://localhost:51192/DocA5/Default2.aspx"
rem pause


SET WAIT_TIME=10
timeout %WAIT_TIME%
taskkill /im chrome.exe
