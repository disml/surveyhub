# SurveyHub – Testing Checklist

## Auth
- [ ] Register with valid data
- [ ] Register with duplicate email/username → error
- [ ] Login with correct credentials
- [ ] Login with wrong password → error + attempt counter
- [ ] Forgot password → email received
- [ ] Reset password link expires after 1hr
- [ ] Logout clears session

## Surveys
- [ ] Create survey with questions (radio, checkbox, text)
- [ ] Edit survey title and questions
- [ ] Delete survey → cascades to responses
- [ ] Activate/deactivate survey toggle
- [ ] Public survey link works without login

## Responses
- [ ] Submit response as guest
- [ ] Submit response as logged-in user
- [ ] Results page shows correct percentages
- [ ] CSV export downloads with correct data

## Files
- [ ] Upload allowed file type (pdf, png, csv)
- [ ] Upload blocked file type → error
- [ ] File size over 5MB → error
- [ ] Download file works

## Premium
- [ ] PayPal sandbox payment flow
- [ ] Premium badge appears after payment
- [ ] Premium expires correctly

## Admin
- [ ] Admin can list all users
- [ ] Admin can change user role
- [ ] Admin can deactivate account
