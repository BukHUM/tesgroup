
Partial Class func
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(sender As Object, e As EventArgs) Handles Me.Load
        If Not IsPostBack Then
            Label1.Text = ""

            Dim inday As String = Request.QueryString("d") & ""
            Dim inweek As String = Request.QueryString("w") & ""

            inday = "2,4"
            inweek = "1,2,3,4,5,6"

            Dim arrDay As String() = inday.Split(",")
            Dim arrWeek As String() = inweek.Split(",")

            'Dim d1 As Date = Now '"2563/08/25"
            Dim d1 As Date = "2563/08/11"
            Dim dayWeek1 = Weekday(d1) 'วันอาทิตย์ได้ 1


            Dim firstweek As Integer = DatePart(DateInterval.WeekOfYear, New Date(d1.Year, d1.Month, "01"))
            Dim weekno As Integer = DatePart(DateInterval.WeekOfYear, d1) - firstweek + 1

            Dim found As Boolean = False
            For i = 0 To arrWeek.Length - 1
                If arrWeek(i) = weekno Then
                    'd1 = DateAdd(DateInterval.Day, (dayWeek1 - 1) * -1, d1)
                    found = True
                    Exit For
                End If
            Next


            If found = True Then
                Dim firstDate As Date = DateAdd(DateInterval.Day, (dayWeek1 - 1) * -1, d1)
                If firstDate.Month <> d1.Month Then
                    For i = dayWeek1 To 0 Step -1
                        firstDate = DateAdd(DateInterval.Day, (i - 1) * -1, d1)
                        If firstDate.Month = d1.Month Then Exit For
                    Next
                End If

                MsgBox(d1 & " - " & firstDate)

                Dim targetDate1 As String = ""
                For i = Weekday(firstDate) To 7
                    For a = 0 To arrDay.Length - 1
                        If i = arrDay(a) Then
                            If targetDate1 <> "" Then targetDate1 &= ","
                            targetDate1 &= firstDate
                        End If
                    Next
                    firstDate = DateAdd(DateInterval.Day, 1, firstDate)
                Next
                Label1.Text = targetDate1
            End If



            Dim d2 As Date = d1
            For i = 1 To 7
                If DateAdd(DateInterval.Day, i, d1).Month = d1.Month Then d2 = DateAdd(DateInterval.Day, i, d1)
            Next
            Dim firstweek2 As Integer = DatePart(DateInterval.WeekOfYear, New Date(d2.Year, d2.Month, "01"))
            Dim weekno2 As Integer = DatePart(DateInterval.WeekOfYear, d2) - firstweek2 + 1
            If weekno2 <= weekno Then
                found = False
            Else
                For a = 0 To arrWeek.Length - 1
                    If arrWeek(a) = weekno2 Then
                        found = True



                        dayWeek1 = Weekday(d2)
                        Dim firstDate As Date = DateAdd(DateInterval.Day, (dayWeek1 - 1) * -1, d2)
                        If firstDate.Month <> d2.Month Then
                            For i = dayWeek1 To 0 Step -1
                                firstDate = DateAdd(DateInterval.Day, (i - 1) * -1, d2)
                                If firstDate.Month = d2.Month Then Exit For
                            Next
                        End If

                        MsgBox(d2 & " - " & firstDate)

                        Dim targetDate1 As String = ""
                        For i = Weekday(firstDate) To 7
                            For aa = 0 To arrDay.Length - 1
                                If i = arrDay(aa) Then
                                    If targetDate1 <> "" Then targetDate1 &= ","
                                    targetDate1 &= firstDate
                                End If
                            Next
                            firstDate = DateAdd(DateInterval.Day, 1, firstDate)
                        Next
                        Label1.Text &= " / " & targetDate1



                        Exit For
                    End If
                Next
            End If





            'Dim firstDate As Date = DateAdd(DateInterval.Day, (dayWeek1 - 1) * -1, d1)
            'If firstDate.Month <> d1.Month Then
            '    For i = dayWeek1 To 0 Step -1
            '        firstDate = DateAdd(DateInterval.Day, (i - 1) * -1, d1)
            '        If firstDate.Month = d1.Month Then Exit For
            '    Next
            'End If

            'MsgBox(d1 & " - " & firstDate)

            'Dim targetDate1 As String = ""
            'For i = Weekday(firstDate) To 7
            '    firstDate = DateAdd(DateInterval.Day, 1, firstDate)
            '    For a = 0 To arrDay.Length - 1
            '        If i = arrDay(a) Then
            '            If targetDate1 <> "" Then targetDate1 &= ","
            '            targetDate1 &= firstDate
            '        End If
            '    Next
            'Next
            'Label1.Text = targetDate1










            'Label1.Text = dayWeek1 & " - " & dayWeek2 & _
            '    "<br />" & d1 & " - " & d2 & _
            '    "<br />" & weekno - firstweek + 1 & " - " & ""
        End If
    End Sub
End Class
