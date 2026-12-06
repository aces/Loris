UPDATE ConfigSettings SET Parent = ( SELECT ID  FROM (SELECT ID FROM ConfigSettings WHERE Name = 'eeg_pipeline') AS subquery ), Label = 'Enable the EEG Browser visualization components' WHERE 
Name = 'useEEGBrowserVisualizationComponents';
