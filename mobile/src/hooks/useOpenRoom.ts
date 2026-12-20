import * as WebBrowser from 'expo-web-browser';
import { Alert, Linking, Platform } from 'react-native';

/** Opens a video room link: a new tab on the web, the in-app browser on a phone (the system browser as a fallback). */
export async function openRoom(url: string): Promise<void> {
  if (Platform.OS === 'web') {
    window.open(url, '_blank', 'noopener');
    return;
  }
  try {
    await WebBrowser.openBrowserAsync(url);
  } catch {
    await Linking.openURL(url);
  }
}

/** A short message as an alert on a phone or window.alert on the web. */
export function notify(title: string, message: string): void {
  if (Platform.OS === 'web') window.alert(message);
  else Alert.alert(title, message);
}
